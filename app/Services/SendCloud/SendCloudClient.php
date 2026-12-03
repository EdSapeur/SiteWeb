<?php

namespace App\Services\SendCloud;

use App\Models\Order;
use App\Services\PackagingWeight;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Création d'expédition/étiquette via SendCloud (API v3), qui relaie
 * ensuite vers Mondial Relay. Le back-office n'utilise actuellement que
 * createOrder() (bouton "Créer un Order" : pousse la commande chez
 * SendCloud, sans étiquette — celle-ci se génère ensuite à la main depuis
 * leur tableau de bord) ; createShipment() ci-dessous, qui enchaîne
 * commande + étiquette en un seul appel, reste disponible si cette
 * seconde étape est automatisée plus tard. Remplace App\Services\MondialRelay\
 * ShipmentClient (appel direct chez Mondial Relay, resté bloqué sur des
 * limites du compte de test). Le widget Point Relais au panier
 * (checkout/index.blade.php) n'est PAS concerné par ce changement : on
 * continue de l'utiliser tel quel, et son identifiant de point relais
 * (Order::relay_id) est transmis à SendCloud via
 * service_point_details.carrier_service_point_id (préfixé "FR", sans
 * tiret et sans le zéro de tête du padding Mondial Relay — voir
 * carrierServicePointId() ci-dessous, confirmé par la recherche de points
 * relais réels via GET /service-points : "032510" en base devient
 * "FR32510", jamais "FR-32510" ni "FR032510").
 *
 * Construit à partir de la documentation officielle SendCloud (API v3 :
 * authentification OAuth2, création de commande, génération d'étiquette
 * synchrone) fournie par le client. Deux incohérences repérées entre le
 * schéma et les exemples de leur propre documentation, gérées ici de
 * façon défensive faute de pouvoir tester depuis l'environnement de
 * développement (mêmes restrictions réseau que pour Mondial Relay) :
 * - la réponse de création d'étiquette peut contenir soit un objet
 *   unique sous "data", soit une liste (l'exemple et le schéma de la doc
 *   se contredisent) ;
 * - le PDF encodé en base64 peut se trouver sous "label.file" (exemple)
 *   ou "label_details.file" (schéma).
 *
 * Configuration requise (voir config/services.php > sendcloud), à
 * obtenir dans le tableau de bord SendCloud avant de pouvoir tester :
 * identifiants OAuth2, integration_id, sender_address_id, le contrat
 * Mondial Relay (contract_id) et le code de l'option de livraison point
 * relais (shipping_option_code) — voir le LISEZ-MOI livré avec ce code
 * pour la liste précise des étapes.
 */
class SendCloudClient
{
    protected const TOKEN_CACHE_KEY = 'sendcloud_access_token';

    protected const OAUTH_URL = 'https://account.sendcloud.com/oauth2/token';

    protected const API_BASE = 'https://panel.sendcloud.sc/api/v3';

    public function createShipment(Order $order): array
    {
        $config = config('services.sendcloud');
        $this->assertConfigured($config);

        $token = $this->getAccessToken($config);
        $shippingOption = $this->resolveShippingOption($order, $config);

        $this->upsertOrder($order, $config, $token, $shippingOption);

        // La création de commande chez SendCloud est asynchrone (précisé
        // dans leur documentation) : on laisse un court délai avant de
        // demander l'étiquette. Valeur choisie par prudence, faute d'un
        // moyen de vérifier l'existence de la commande avant ce délai.
        if (! app()->runningUnitTests()) {
            usleep(1500000);
        }

        return $this->requestLabel($order, $config, $token, $shippingOption);
    }

    /**
     * Ne fait que pousser la commande chez SendCloud (POST /orders),
     * sans demander l'étiquette — utilisé par le bouton "Créer un Order"
     * du back-office. La génération de l'étiquette (et la facturation qui
     * va avec) se fait ensuite à la main depuis le tableau de bord
     * SendCloud, le temps de finir de valider la configuration
     * (shipping_option_code, casiers vs boutiques, etc.). createShipment()
     * ci-dessus, qui enchaîne les deux étapes, reste disponible si cette
     * étape est automatisée plus tard.
     *
     * Retourne le shipping_option_code/contract_id effectivement envoyés à
     * SendCloud pour cette commande (utile à afficher à l'admin pour
     * vérifier, sans avoir à rouvrir .env, que le bon produit a bien été
     * choisi), accompagnés d'un avertissement textuel ('note') si la
     * distinction casier/boutique n'a pas pu être vérifiée avec certitude
     * et que le code boutique a donc été utilisé par défaut — voir
     * resolveShippingOption() ci-dessous. 'note' est `null` si tout s'est
     * déroulé normalement.
     */
    public function createOrder(Order $order): array
    {
        $config = config('services.sendcloud');
        $this->assertConfigured($config);

        $token = $this->getAccessToken($config);
        $shippingOption = $this->resolveShippingOption($order, $config);

        $this->upsertOrder($order, $config, $token, $shippingOption);

        return $shippingOption;
    }

    /**
     * Demande l'étiquette (POST /orders/create-label-sync) pour une
     * commande dont l'Order a déjà été créé chez SendCloud via
     * createOrder() ci-dessus — utilisé par le bouton "Imprimer étiquette"
     * du back-office, qui n'apparaît qu'une fois l'Order créé.
     *
     * Repousse d'abord la commande (upsert, sans effet de bord ni
     * facturation) avant de demander l'étiquette : constaté en test réel
     * qu'un Order créé avant une correction de format ("Service point not
     * found" pour un identifiant mal calculé) restait bloqué sur
     * l'ancienne valeur côté SendCloud tant qu'on ne repoussait pas la
     * commande — create-label-sync ne relit pas service_point_details
     * depuis ce qu'on lui envoie, seulement depuis ce qui est déjà
     * enregistré sur l'Order. Ce nouvel appel garantit que SendCloud a
     * toujours la dernière version (point relais, adresse, option de
     * livraison) avant l'étape qui facture réellement.
     *
     * Ajoute 'note' au résultat (voir resolveShippingOption()) pour la
     * même raison que createOrder() ci-dessus.
     */
    public function createLabelForExistingOrder(Order $order): array
    {
        $config = config('services.sendcloud');
        $this->assertConfigured($config);

        $token = $this->getAccessToken($config);
        $shippingOption = $this->resolveShippingOption($order, $config);

        $this->upsertOrder($order, $config, $token, $shippingOption);

        if (! app()->runningUnitTests()) {
            usleep(1500000);
        }

        return $this->requestLabel($order, $config, $token, $shippingOption) + ['note' => $shippingOption['note']];
    }

    protected function assertConfigured(array $config): void
    {
        $this->assertOAuthConfigured($config);

        foreach (['integration_id', 'shipping_option_code'] as $key) {
            if (empty($config[$key] ?? null)) {
                throw new SendCloudShipmentException("Configuration SendCloud manquante : {$key}.");
            }
        }
    }

    protected function assertOAuthConfigured(array $config): void
    {
        foreach (['client_id', 'client_secret'] as $key) {
            if (empty($config['oauth'][$key] ?? null)) {
                throw new SendCloudShipmentException("Configuration SendCloud manquante : oauth.{$key}.");
            }
        }
    }

    /**
     * Liste les adresses expéditeur enregistrées dans le compte SendCloud —
     * sert uniquement à retrouver l'identifiant numérique à mettre dans
     * SENDCLOUD_SENDER_ADDRESS_ID (page de diagnostic back-office). Ne
     * nécessite que les identifiants OAuth2, pas le reste de la
     * configuration (c'est justement ce que cet appel aide à trouver).
     */
    public function listSenderAddresses(): array
    {
        $config = config('services.sendcloud');
        $this->assertOAuthConfigured($config);
        $token = $this->getAccessToken($config);

        $response = Http::withToken($token)->get(self::API_BASE.'/addresses/sender-addresses', ['page_size' => 100]);

        if ($response->failed()) {
            throw new SendCloudShipmentException(
                "Échec de la récupération des adresses expéditeur SendCloud (HTTP {$response->status()})."
                .$this->debugSuffix($response)
            );
        }

        return $response->json('data') ?? [];
    }

    /**
     * Interroge l'API "Shipping options" de SendCloud pour un trajet et un
     * poids donnés, filtrée sur Mondial Relay en point relais — sert à
     * retrouver le "code" exact (SENDCLOUD_SHIPPING_OPTION_CODE) et
     * l'identifiant de contrat (SENDCLOUD_CONTRACT_ID) associés au compte,
     * depuis la page de diagnostic back-office. Documentation officielle :
     * POST /shipping-options, filtres from/to_postal_code + from/to_country
     * + parcels[].weight + carrier_code + functionalities.last_mile.
     */
    public function listShippingOptions(array $filters): array
    {
        $config = config('services.sendcloud');
        $this->assertOAuthConfigured($config);
        $token = $this->getAccessToken($config);

        // Pas de filtre functionalities.last_mile=service_point ici : on a
        // besoin de voir TOUTES les options Mondial Relay (y compris les
        // livraisons à domicile) pour repérer, en les comparant, laquelle
        // correspond aux casiers ("Locker 24/7") — un filtrage trop strict
        // masquait cette ligne à l'usage (voir la page de diagnostic).
        $payload = array_merge([
            'carrier_code' => 'mondial_relay',
            'calculate_quotes' => true,
        ], $filters);

        $response = Http::withToken($token)->post(self::API_BASE.'/shipping-options', $payload);

        if ($response->failed()) {
            throw new SendCloudShipmentException(
                "Échec de la récupération des options de livraison SendCloud (HTTP {$response->status()})."
                .$this->debugSuffix($response, $payload)
            );
        }

        return $response->json('data') ?? [];
    }

    /**
     * Liste les intégrations (boutiques/connexions API) du compte
     * SendCloud — sert à retrouver l'identifiant numérique à mettre dans
     * SENDCLOUD_INTEGRATION_ID (page de diagnostic back-office).
     * Documentation officielle : GET /integrations, réponse
     * {data: [{id, shop_name, shop_url, type, service_point_enabled,
     * service_point_carriers, ...}]}.
     */
    public function listIntegrations(): array
    {
        $config = config('services.sendcloud');
        $this->assertOAuthConfigured($config);
        $token = $this->getAccessToken($config);

        $response = Http::withToken($token)->get(self::API_BASE.'/integrations');

        if ($response->failed()) {
            throw new SendCloudShipmentException(
                "Échec de la récupération des intégrations SendCloud (HTTP {$response->status()})."
                .$this->debugSuffix($response)
            );
        }

        return $response->json('data') ?? [];
    }

    /**
     * Recherche un point relais chez SendCloud à partir de l'identifiant
     * brut du transporteur (ex. "026698" ou "FR-026698") — sert à vérifier
     * si SendCloud reconnaît ce point avant de créer une expédition, et à
     * récupérer son identifiant interne SendCloud (id) le cas échéant.
     * Documentation officielle : GET /service-points, filtré par
     * country_code + carrier_code + carrier_service_point_id.
     *
     * carrier_code et carrier_service_point_id sont documentés comme des
     * paramètres "form / explode" (répétés tels quels dans l'URL,
     * ex. carrier_code=mondial_relay), pas des tableaux indexés à la PHP
     * (carrier_code[0]=mondial_relay). PHP\http_build_query() produit
     * cette dernière forme dès qu'on lui passe un tableau — SendCloud ne la
     * reconnaît pas comme le paramètre attendu (constaté en test réel :
     * "Provide exactly one carrier scope" alors que carrier_code était
     * bien fourni). Comme on n'a jamais besoin que d'une seule valeur ici,
     * on construit la chaîne de requête à la main pour éviter ce piège.
     */
    public function findServicePoint(string $carrierServicePointId, string $countryCode = 'FR', string $carrierCode = 'mondial_relay'): ?array
    {
        $config = config('services.sendcloud');
        $this->assertOAuthConfigured($config);
        $token = $this->getAccessToken($config);

        $query = http_build_query([
            'country_code' => $countryCode,
            'carrier_code' => $carrierCode,
            'carrier_service_point_id' => $carrierServicePointId,
            'limit' => 1,
        ]);

        $response = Http::withToken($token)->get(self::API_BASE.'/service-points?'.$query);

        if ($response->failed()) {
            throw new SendCloudShipmentException(
                "Échec de la recherche de point relais SendCloud (HTTP {$response->status()})."
                .$this->debugSuffix($response)
            );
        }

        return $response->json('data.results.0');
    }

    /**
     * Recherche les points relais Mondial Relay les plus proches d'un code
     * postal, tels que SendCloud les connaît réellement — sert à vérifier
     * que le transporteur "mondial_relay" est bien reconnu et couvert par
     * SendCloud dans l'absolu (indépendamment d'un identifiant précis), et
     * à comparer les identifiants qu'ils renvoient avec ceux produits par
     * le widget Mondial Relay au panier. Documentation officielle :
     * GET /service-points, filtré par country_code + carrier_code +
     * address_postal_code, résultats triés par proximité.
     */
    public function searchNearbyServicePoints(string $postalCode, string $countryCode = 'FR', string $carrierCode = 'mondial_relay', int $limit = 5): array
    {
        $config = config('services.sendcloud');
        $this->assertOAuthConfigured($config);
        $token = $this->getAccessToken($config);

        $query = http_build_query([
            'country_code' => $countryCode,
            'carrier_code' => $carrierCode,
            'address_postal_code' => $postalCode,
            'limit' => $limit,
        ]);

        $response = Http::withToken($token)->get(self::API_BASE.'/service-points?'.$query);

        if ($response->failed()) {
            throw new SendCloudShipmentException(
                "Échec de la recherche de points relais à proximité (HTTP {$response->status()})."
                .$this->debugSuffix($response)
            );
        }

        return $response->json('data.results') ?? [];
    }

    protected function getAccessToken(array $config): string
    {
        return Cache::remember(self::TOKEN_CACHE_KEY, 3300, function () use ($config) {
            $response = Http::asForm()
                ->withBasicAuth($config['oauth']['client_id'], $config['oauth']['client_secret'])
                ->post(self::OAUTH_URL, [
                    'grant_type' => 'client_credentials',
                    'scope' => 'api',
                ]);

            if ($response->failed()) {
                throw new SendCloudShipmentException(
                    "Échec de l'authentification SendCloud (HTTP {$response->status()})."
                    .$this->debugSuffix($response)
                );
            }

            return $response->json('access_token');
        });
    }

    protected function upsertOrder(Order $order, array $config, string $token, array $shippingOption): void
    {
        $payload = [$this->buildOrderPayload($order, $config, $shippingOption)];

        $response = Http::withToken($token)->post(self::API_BASE.'/orders', $payload);

        if ($response->failed()) {
            throw new SendCloudShipmentException(
                "Échec de la création de la commande SendCloud (HTTP {$response->status()})."
                .$this->debugSuffix($response, $payload)
            );
        }
    }

    protected function buildOrderPayload(Order $order, array $config, array $shippingOption): array
    {
        $booksWeight = (int) $order->items->sum(
            fn ($item) => ($item->book?->weight_grams ?? 0) * $item->qty
        );
        $qty = (int) $order->items->sum('qty');
        $weightKg = max(0.1, PackagingWeight::add($booksWeight, $qty) / 1000);

        return [
            'order_id' => (string) $order->id,
            'order_number' => $order->ref,
            'order_details' => [
                'integration' => ['id' => (int) $config['integration_id']],
                'status' => ['code' => $order->status, 'message' => $order->statusLabel()],
                'order_created_at' => $order->created_at->toIso8601String(),
                'order_items' => $order->items->map(fn ($item) => [
                    'name' => $item->title,
                    'quantity' => $item->qty,
                    'unit_price' => ['value' => (float) $item->unit_price, 'currency' => 'EUR'],
                    'total_price' => ['value' => (float) $item->line_total, 'currency' => 'EUR'],
                ])->values()->all(),
            ],
            'payment_details' => [
                'total_price' => ['value' => (float) $order->total, 'currency' => 'EUR'],
                'status' => ['code' => 'paid', 'message' => 'Payée'],
            ],
            'shipping_address' => array_filter([
                'name' => $order->first_name && $order->last_name
                    ? "{$order->first_name} {$order->last_name}"
                    : $order->user->name,
                'address_line_1' => $order->address,
                'postal_code' => $order->postal_code,
                'city' => $order->city,
                'country_code' => 'FR',
                'email' => $order->user->email,
                'phone_number' => $this->formatPhone($order->user->phone),
            ]),
            // Absent pour une livraison à domicile (pas de point relais) —
            // sa présence, même avec une valeur vide, a déjà fait échouer
            // des commandes de point relais par le passé ("Service point
            // not found"), donc on ne l'inclut que lorsqu'un point relais
            // existe réellement.
            ...($order->relay_id ? [
                'service_point_details' => [
                    'carrier_service_point_id' => $this->carrierServicePointId($order->relay_id),
                ],
            ] : []),
            'shipping_details' => [
                'measurement' => ['weight' => ['value' => $weightKg, 'unit' => 'kg']],
                'ship_with' => [
                    'type' => 'shipping_option_code',
                    'properties' => array_filter([
                        'shipping_option_code' => $shippingOption['shipping_option_code'],
                        'contract_id' => $shippingOption['contract_id'] ? (int) $shippingOption['contract_id'] : null,
                    ]),
                ],
            ],
        ];
    }

    /**
     * Un point relais "en boutique" et un casier automatique ("Locker
     * 24/7") sont deux produits Mondial Relay distincts chez SendCloud,
     * chacun avec son propre shipping_option_code/contract_id — constaté
     * en test réel : avec le code point relais configuré par défaut, une
     * commande vers un casier retombait silencieusement en livraison à
     * domicile (à l'adresse du casier), SendCloud n'ayant pas ce produit
     * pour un casier. On interroge donc leur API "Service Points" (déjà
     * utilisée par la page de diagnostic) pour savoir si le point choisi
     * par le client est un casier (general_shop_type === "locker"), et on
     * bascule alors sur le second jeu de réglages s'il est configuré.
     *
     * Un premier essai avalait silencieusement tout échec de cette
     * vérification (point non trouvé, erreur réseau, champ absent de la
     * réponse) pour retomber sur le code boutique — mais un cas réel a
     * montré que ce silence masquait le problème plutôt que de le
     * signaler : mieux vaut continuer (pas d'erreur bloquante) mais
     * renvoyer un avertissement explicite dans 'note', que l'appelant
     * affichera à l'admin, chaque fois qu'on n'a PAS pu confirmer avec
     * certitude qu'il s'agissait bien d'une boutique.
     */
    protected function resolveShippingOption(Order $order, array $config): array
    {
        // Livraison à domicile : pas de point relais du tout, donc pas de
        // détection casier/boutique à faire — un produit "point relais"
        // attend justement un point relais et ferait échouer la commande
        // ("Service point not found") si on l'utilisait ici par défaut. Un
        // produit dédié est donc obligatoire pour ce mode de livraison.
        if (! $order->relay_id) {
            if (empty($config['shipping_option_code_home'])) {
                throw new SendCloudShipmentException(
                    'Configuration SendCloud manquante : shipping_option_code_home (nécessaire pour la livraison à domicile).'
                );
            }

            return [
                'shipping_option_code' => $config['shipping_option_code_home'],
                'contract_id' => $config['contract_id_home'] ?? $config['contract_id'],
                'note' => null,
            ];
        }

        $shopOption = [
            'shipping_option_code' => $config['shipping_option_code'],
            'contract_id' => $config['contract_id'],
        ];

        if (empty($config['shipping_option_code_locker'])) {
            return $shopOption + ['note' => null];
        }

        try {
            $point = $this->findServicePoint($this->carrierServicePointId($order->relay_id));
        } catch (SendCloudShipmentException $e) {
            return $shopOption + ['note' => "Impossible de vérifier si le point relais est une boutique ou un casier auprès de SendCloud ({$e->getMessage()}) — code boutique utilisé par défaut, à vérifier manuellement."];
        }

        $type = $point['general_shop_type'] ?? null;

        if ($type === 'locker') {
            return [
                'shipping_option_code' => $config['shipping_option_code_locker'],
                'contract_id' => $config['contract_id_locker'] ?? $config['contract_id'],
                'note' => null,
            ];
        }

        if ($type !== 'servicepoint') {
            $typeDescription = $type ?? 'absent';

            return $shopOption + ['note' => "SendCloud ne renvoie pas de type \"locker\" ni \"servicepoint\" pour ce point relais (type reçu : {$typeDescription}) — code boutique utilisé par défaut, à vérifier manuellement."];
        }

        return $shopOption + ['note' => null];
    }

    /**
     * "This shipping method does not support service points" à l'appel
     * réel : le ship_with envoyé à la création de l'Order (POST /orders)
     * n'est apparemment pas celui retenu pour la génération de l'étiquette
     * — leur documentation montre d'ailleurs un exemple
     * (CreateLabelUsingShipWithSync) où ship_with est fourni directement
     * à CETTE requête, pas seulement à la création de commande. On le
     * renvoie donc ici aussi, avec la même détection casier/boutique.
     *
     * Identifie la commande par order_id (clé unique chez nous), pas par
     * order_number (notre référence, ex. "EDS-2026-0002") : constaté en
     * usage réel ("multiple_orders_found... Use 'order_id' instead") que
     * SendCloud peut avoir enregistré plusieurs Order distincts partageant
     * le même order_number (essais successifs avant la mise en prod), ce
     * qui rend order_number ambigu et fait échouer cette étape — order_id
     * reste lui unique.
     */
    protected function requestLabel(Order $order, array $config, string $token, array $shippingOption): array
    {
        $payload = array_filter([
            'integration_id' => (int) $config['integration_id'],
            'sender_address_id' => $config['sender_address_id'] ? (int) $config['sender_address_id'] : null,
            'label_details' => ['mime_type' => 'application/pdf', 'dpi' => 72],
            'ship_with' => [
                'type' => 'shipping_option_code',
                'properties' => array_filter([
                    'shipping_option_code' => $shippingOption['shipping_option_code'],
                    'contract_id' => $shippingOption['contract_id'] ? (int) $shippingOption['contract_id'] : null,
                ]),
            ],
            'order' => ['order_id' => (string) $order->id],
        ], fn ($value) => $value !== null);

        $response = Http::withToken($token)->post(self::API_BASE.'/orders/create-label-sync', $payload);

        if ($response->failed()) {
            throw new SendCloudShipmentException(
                "Échec de la création de l'étiquette SendCloud (HTTP {$response->status()})."
                .$this->debugSuffix($response, $payload)
            );
        }

        $data = $response->json('data');
        $result = (is_array($data) && array_is_list($data)) ? ($data[0] ?? null) : $data;

        if (! $result || empty($result['tracking_number'])) {
            throw new SendCloudShipmentException(
                "Réponse inattendue de SendCloud : pas de numéro de suivi dans la réponse."
                .$this->debugSuffix($response, $payload)
            );
        }

        return [
            'tracking_number' => $result['tracking_number'],
            'label_url' => $this->storeLabel($order, $result),
        ];
    }

    /**
     * Enregistre le PDF de l'étiquette dans notre propre stockage public
     * plutôt que de garder le lien SendCloud tel quel : ce lien exige le
     * jeton d'authentification pour être téléchargé (il ne fonctionnerait
     * donc pas si l'admin cliquait dessus depuis son navigateur).
     */
    protected function storeLabel(Order $order, array $result): ?string
    {
        $base64 = $result['label']['file'] ?? $result['label_details']['file'] ?? null;

        if (! $base64) {
            return $result['documents'][0]['link'] ?? null;
        }

        $path = "labels/mondial-relay-{$order->ref}.pdf";
        Storage::disk('public')->put($path, base64_decode($base64));

        return Storage::disk('public')->url($path);
    }

    /**
     * SendCloud a rejeté l'identifiant brut ("026698") puis un préfixe
     * avec tiret ("FR-026698") : "Service point not found" dans les deux
     * cas. Confirmé par une recherche réelle de points relais Mondial
     * Relay via GET /service-points (points relais autour de Lure) : le
     * format que SendCloud reconnaît réellement est "FR" collé aux
     * chiffres, SANS le zéro de tête que Mondial Relay ajoute pour padder
     * ses identifiants sur 6 chiffres — "032510" (widget Mondial Relay)
     * devient "FR32510" chez SendCloud, pas "FR032510".
     *
     * Un point avec DEUX zéros de tête ("008813", pour un identifiant
     * SendCloud "08813" à 5 chiffres) a révélé qu'un simple ltrim() sur
     * tous les zéros de tête retire un caractère de trop ("8813" au lieu
     * de "08813") : la génération d'étiquette échouait alors avec "Service
     * point not found" pour ce point précis, alors que le tout premier
     * (un seul zéro de tête) fonctionnait. La bonne règle n'est pas
     * "retirer tous les zéros de tête" mais "retirer exactement le
     * premier caractère" du padding à 6 chiffres de Mondial Relay, quel
     * qu'il soit — les deux règles coïncident avec un seul zéro de tête,
     * ce qui avait masqué l'erreur jusqu'ici.
     */
    protected function carrierServicePointId(?string $relayId): ?string
    {
        if (! $relayId) {
            return $relayId;
        }

        if (str_starts_with($relayId, 'FR')) {
            return $relayId;
        }

        $digits = strlen($relayId) === 6 ? substr($relayId, 1) : $relayId;

        return 'FR'.$digits;
    }

    protected function formatPhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($phone, '+')) {
            return '+'.$digits;
        }

        return '+33'.ltrim($digits, '0');
    }

    /**
     * Ajoute la requête envoyée et la réponse brute au message d'erreur
     * affiché dans le back-office, pour pouvoir ajuster le code sans
     * avoir à reproduire l'appel ailleurs (l'API SendCloud n'est pas
     * joignable depuis l'environnement de développement où ce code est
     * écrit). Les identifiants OAuth2 ne transitent jamais dans le corps
     * des requêtes affichées ici (authentification par en-tête HTTP Basic
     * puis jeton Bearer), donc rien à masquer.
     */
    protected function debugSuffix($response, ?array $payload = null): string
    {
        $suffix = '';

        if ($payload !== null) {
            $suffix .= "\n\n--- Requête envoyée ---\n".substr(json_encode($payload, JSON_UNESCAPED_UNICODE), 0, 2000);
        }

        return $suffix."\n\n--- Réponse brute reçue ---\n".substr($response->body(), 0, 1500);
    }
}
