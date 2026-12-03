<?php

namespace App\Services\PayPal;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Paiement en ligne via l'API REST PayPal (Orders v2), en remplacement du
 * paiement par carte simulé jusqu'ici ("cb"). Deux appels serveur
 * seulement : créer la commande PayPal (montant calculé côté serveur à
 * partir du panier, jamais depuis le client) puis la capturer une fois que
 * le client a approuvé le paiement dans le bouton PayPal — voir
 * CheckoutController::createPaypalOrder()/capturePaypalOrder().
 *
 * Bascule Sandbox/Live entièrement pilotée par PAYPAL_MODE (voir
 * config/services.php > paypal) : aucune autre valeur ne change entre les
 * deux, seuls les identifiants et l'URL de base changent.
 */
class PayPalClient
{
    protected const TOKEN_CACHE_KEY = 'paypal_access_token';

    public function createOrder(float $amount, string $currency = 'EUR'): string
    {
        $config = $this->assertConfigured();
        $token = $this->getAccessToken($config);

        $response = Http::withToken($token)->post($this->baseUrl($config).'/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'amount' => [
                    'currency_code' => $currency,
                    'value' => number_format($amount, 2, '.', ''),
                ],
            ]],
            // On a déjà collecté l'adresse de livraison nous-mêmes (point
            // relais/adresse choisie au panier) : NO_SHIPPING indique à
            // PayPal de ne pas la redemander ni proposer de "livrer à
            // l'adresse de facturation" dans son propre formulaire —
            // fonctionne aussi bien pour le compte PayPal que pour le
            // paiement par carte invité.
            'application_context' => [
                'shipping_preference' => 'NO_SHIPPING',
            ],
        ]);

        if ($response->failed()) {
            throw new PayPalPaymentException(
                "Échec de la création de la commande PayPal (HTTP {$response->status()})."
                .$this->debugSuffix($response)
            );
        }

        $id = $response->json('id');

        if (! $id) {
            throw new PayPalPaymentException(
                "Réponse inattendue de PayPal : pas d'identifiant de commande dans la réponse."
                .$this->debugSuffix($response)
            );
        }

        return $id;
    }

    /**
     * @return array{status: string, capture_id: string}
     */
    public function captureOrder(string $paypalOrderId): array
    {
        $config = $this->assertConfigured();
        $token = $this->getAccessToken($config);

        // PayPal exige un objet JSON, même vide ("{}"), pour cet appel —
        // Http::post() sans second argument encode un tableau PHP vide en
        // "[]", que PayPal rejette avec MALFORMED_REQUEST_JSON (constaté en
        // test réel). (object) [] force l'encodage en "{}".
        $response = Http::withToken($token)
            ->post($this->baseUrl($config)."/v2/checkout/orders/{$paypalOrderId}/capture", (object) []);

        if ($response->failed()) {
            throw new PayPalPaymentException(
                "Échec de la capture du paiement PayPal (HTTP {$response->status()})."
                .$this->debugSuffix($response)
            );
        }

        $status = $response->json('status');
        $captureId = $response->json('purchase_units.0.payments.captures.0.id');

        if ($status !== 'COMPLETED' || ! $captureId) {
            throw new PayPalPaymentException(
                "Le paiement PayPal n'a pas été confirmé (statut reçu : ".($status ?? 'absent').')'
                .$this->debugSuffix($response)
            );
        }

        return ['status' => $status, 'capture_id' => $captureId];
    }

    protected function getAccessToken(array $config): string
    {
        return Cache::remember(self::TOKEN_CACHE_KEY.':'.$config['mode'], 25200, function () use ($config) {
            $response = Http::asForm()
                ->withBasicAuth($config['client_id'], $config['client_secret'])
                ->post($this->baseUrl($config).'/v1/oauth2/token', [
                    'grant_type' => 'client_credentials',
                ]);

            if ($response->failed()) {
                throw new PayPalPaymentException(
                    "Échec de l'authentification PayPal (HTTP {$response->status()})."
                    .$this->debugSuffix($response)
                );
            }

            return $response->json('access_token');
        });
    }

    protected function assertConfigured(): array
    {
        $config = config('services.paypal');

        foreach (['client_id', 'client_secret'] as $key) {
            if (empty($config[$key] ?? null)) {
                throw new PayPalPaymentException("Configuration PayPal manquante : {$key}.");
            }
        }

        return $config;
    }

    protected function baseUrl(array $config): string
    {
        return $config['mode'] === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    protected function debugSuffix($response): string
    {
        return "\n\n--- Réponse brute reçue ---\n".substr($response->body(), 0, 1500);
    }
}
