<?php

namespace App\Services\MondialRelay;

use App\Models\Order;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Facades\Http;
use SimpleXMLElement;
use Throwable;

/**
 * Création d'expédition/étiquette via l'API Connect (REST) de Mondial
 * Relay — distincte du widget Point Relais (SOAP, voir
 * checkout/index.blade.php) qui ne fait que la recherche/sélection d'un
 * point relais.
 *
 * Construit à partir d'un kit d'exemple officiel Mondial Relay (SDK PHP,
 * classe MondialRelayWebAPI::CreateShipmentV2) fourni par le client, qui a
 * permis de confirmer plusieurs points restés incertains après deux
 * essais infructueux (voir l'historique dans les échanges avec le
 * client) :
 * - la requête ET la réponse sont bien en XML — le JSON avec des noms
 *   "xxxField" observé lors des essais précédents n'apparaissait que
 *   parce que le client HTTP demandait implicitement du JSON
 *   (Accept: application/json) ; en demandant explicitement du XML, les
 *   noms redeviennent ceux du schéma d'origine (Context, Code...) ;
 * - l'élément racine a besoin de 3 déclarations d'espace de noms XML,
 *   dont un qui ressemblait à une valeur "exemple" du schéma
 *   (http://www.example.org/Request) mais qui est en réalité la valeur
 *   réellement utilisée en production ;
 * - OutputType attendu est "PdfUrl" (pas "PDF") et OutputFormat "10x15" ;
 * - VersionAPI attendu est "1.0" (pas une chaîne vide) ;
 * - le numéro de suivi/expédition ne se trouve pas dans les codes-barres
 *   mais dans RawContent.LabelValues, l'entrée dont l'attribut Key vaut
 *   "MR.Expedition.NumeroExpedition".
 *
 * Deux essais sur le mode de livraison (DeliveryMode.Mode) :
 * - "24R" : reconnu comme produit valide ("Point Relais L (24R)" cité
 *   explicitement dans le message d'erreur) mais échec avec "Le plan de
 *   tri est introuvable" — semble être un problème de configuration du
 *   compte de test (pas de route/plan de tri configurée pour le code
 *   postal expéditeur utilisé), pas un problème de code ;
 * - "LDP" (utilisé par le kit d'exemple officiel) : rejeté d'emblée comme
 *   "produit non autorisé" pour ce compte.
 * "24R" est donc retenu comme le bon code.
 *
 * L'avertissement "Le champ Location pour le mode de livraison est
 * invalide" est resté identique dans tous les essais (24R et LDP, avec
 * "FR066974" puis "066974" seul), quel que soit le mode — signe que le
 * format de la valeur elle-même pose problème. On essaie ici "FR-" +
 * identifiant avec un tiret (ex. "FR-066974").
 *
 * Le format de Location comme ATTRIBUT de DeliveryMode (et non comme
 * contenu textuel de la balise) reste inchangé : confirmé à la fois par
 * le schéma XSD (ProductConfigurationType déclare Location comme
 * attribute, avec une séquence d'éléments vide) et par le kit d'exemple
 * officiel (`$xml_Mode->setAttribute("Location", ...)`) — une suggestion
 * contraire reçue par ailleurs n'a donc pas été retenue.
 */
class ShipmentClient
{
    public function createShipment(Order $order): array
    {
        $config = config('services.mondial_relay');
        $requestXml = $this->buildXml($order, $config);

        $response = Http::withHeaders([
            'Content-Type' => 'text/xml',
            'Accept' => 'application/xml',
        ])
            ->withBody($requestXml, 'text/xml')
            ->timeout(20)
            ->post($config['connect']['url']);

        if ($response->failed()) {
            throw new MondialRelayShipmentException(
                "Erreur HTTP {$response->status()} lors de l'appel à l'API Mondial Relay."
                .$this->debugSuffix($response, $requestXml, $config)
            );
        }

        try {
            $xml = new SimpleXMLElement($response->body());
        } catch (Throwable $e) {
            throw new MondialRelayShipmentException(
                "Réponse illisible de l'API Mondial Relay (pas du XML valide)."
                .$this->debugSuffix($response, $requestXml, $config)
            );
        }

        $errors = collect($xml->StatusList->Status ?? [])
            ->map(fn ($status) => (string) $status->attributes()->Message)
            ->filter()
            ->implode(' / ');

        if ($errors !== '') {
            throw new MondialRelayShipmentException($errors.$this->debugSuffix($response, $requestXml, $config));
        }

        $label = $xml->ShipmentsList->Shipment[0]->LabelList->Label[0] ?? null;

        if (! $label || empty((string) $label->Output)) {
            throw new MondialRelayShipmentException(
                "Réponse inattendue de l'API Mondial Relay : pas d'étiquette dans la réponse."
                .$this->debugSuffix($response, $requestXml, $config)
            );
        }

        $trackingNumber = collect($label->RawContent->LabelValues ?? [])
            ->first(fn ($value) => (string) $value->attributes()->Key === 'MR.Expedition.NumeroExpedition');

        $trackingNumber = $trackingNumber ? (string) $trackingNumber->attributes()->Value : null;

        if (! $trackingNumber) {
            throw new MondialRelayShipmentException(
                "Réponse inattendue de l'API Mondial Relay : pas de numéro de suivi dans la réponse."
                .$this->debugSuffix($response, $requestXml, $config)
            );
        }

        return [
            'tracking_number' => $trackingNumber,
            'label_url' => (string) $label->Output,
        ];
    }

    /**
     * Construit la requête en XML "à la main" via DOMDocument plutôt que
     * SimpleXMLElement : SimpleXMLElement::addAttribute() ne sait pas
     * déclarer un espace de noms ("xmlns:xsd=...") correctement — il
     * produit un attribut "xsd=..." invalide, sans le préfixe "xmlns:".
     * DOMDocument::setAttribute(), utilisé par le kit d'exemple officiel,
     * ne souffre pas de cette limitation.
     */
    protected function buildXml(Order $order, array $config): string
    {
        $shipment = $this->buildShipment($order, $config);

        $dom = new DOMDocument('1.0', 'utf-8');

        $root = $dom->createElement('ShipmentCreationRequest');
        $root->setAttribute('xmlns:xsd', 'http://www.w3.org/2001/XMLSchema');
        $root->setAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $root->setAttribute('xmlns', 'http://www.example.org/Request');
        $dom->appendChild($root);

        $context = $dom->createElement('Context');
        $context->appendChild($dom->createElement('Login', htmlspecialchars($config['connect']['login'])));
        $context->appendChild($dom->createElement('Password', htmlspecialchars($config['connect']['password'])));
        $context->appendChild($dom->createElement('CustomerId', htmlspecialchars($config['connect']['customer_id'])));
        $context->appendChild($dom->createElement('Culture', 'fr-FR'));
        $context->appendChild($dom->createElement('VersionAPI', '1.0'));
        $root->appendChild($context);

        $outputOptions = $dom->createElement('OutputOptions');
        $outputOptions->appendChild($dom->createElement('OutputFormat', '10x15'));
        $outputOptions->appendChild($dom->createElement('OutputType', 'PdfUrl'));
        $root->appendChild($outputOptions);

        $shipmentNode = $dom->createElement('Shipment');
        $shipmentNode->appendChild($dom->createElement('OrderNo', htmlspecialchars($shipment['OrderNo'])));
        $shipmentNode->appendChild($dom->createElement('ParcelCount', (string) $shipment['ParcelCount']));
        $shipmentNode->appendChild($dom->createElement('DeliveryInstruction'));

        // Essai demandé par le client malgré le schéma XSD et le kit
        // d'exemple officiel (qui mettent tous deux Location en attribut,
        // pas en contenu) : Location comme texte de la balise plutôt que
        // comme attribut, puisque l'attribut n'a pas fonctionné.
        //$delivery = $dom->createElement('DeliveryMode', $shipment['DeliveryMode']['Location']);
		$delivery = $dom->createElement('DeliveryMode', 'FR-00001');
        $delivery->setAttribute('Mode', $shipment['DeliveryMode']['Mode']);
        $shipmentNode->appendChild($delivery);

        $collection = $dom->createElement('CollectionMode');
        $collection->setAttribute('Mode', $shipment['CollectionMode']['Mode']);
        $shipmentNode->appendChild($collection);

        $parcels = $dom->createElement('Parcels');
        foreach ($shipment['Parcels'] as $parcel) {
            $parcelNode = $dom->createElement('Parcel');
            $weight = $dom->createElement('Weight');
            $weight->setAttribute('Value', (string) $parcel['Weight']['Value']);
            $weight->setAttribute('Unit', $parcel['Weight']['Unit']);
            $parcelNode->appendChild($weight);
            $parcels->appendChild($parcelNode);
        }
        $shipmentNode->appendChild($parcels);

        $shipmentNode->appendChild($this->buildAddressNode($dom, 'Sender', $shipment['Sender']['Address']));
        $shipmentNode->appendChild($this->buildAddressNode($dom, 'Recipient', $shipment['Recipient']['Address']));

        $shipmentsList = $dom->createElement('ShipmentsList');
        $shipmentsList->appendChild($shipmentNode);
        $root->appendChild($shipmentsList);

        return $dom->saveXML();
    }

    protected function buildAddressNode(DOMDocument $dom, string $type, array $address): DOMElement
    {
        $wrapper = $dom->createElement($type);
        $addressNode = $dom->createElement('Address');

        foreach ($address as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $addressNode->appendChild($dom->createElement($key, htmlspecialchars((string) $value)));
        }

        $wrapper->appendChild($addressNode);

        return $wrapper;
    }

    protected function buildShipment(Order $order, array $config): array
    {
        $weightGrams = max(100, (int) $order->items->sum(
            fn ($item) => ($item->book?->weight_grams ?? 0) * $item->qty
        ));

        // Essais précédents sur ce champ, tous avec le même avertissement
        // "Le champ Location...est invalide" : "FR" + identifiant collés
        // (ex. "FR066974", format du kit d'exemple officiel), puis
        // l'identifiant brut seul (ex. "066974"). On essaie ici "FR-" +
        // identifiant avec un tiret.
        $relayId = $order->relay_id;
        if ($relayId && ! str_starts_with($relayId, 'FR')) {
            $relayId = 'FR-'.$relayId;
        }

        return [
            'OrderNo' => substr($order->ref, 0, 15),
            'ParcelCount' => 1,
            'DeliveryMode' => ['Mode' => '24R', 'Location' => $relayId],
            'CollectionMode' => ['Mode' => 'CCC'],
            'Parcels' => [
                ['Weight' => ['Value' => $weightGrams, 'Unit' => 'gr']],
            ],
            // Convention reprise du kit d'exemple officiel : le nom
            // (personne ou entreprise) tient entier dans Firstname,
            // Lastname reste vide.
            'Sender' => ['Address' => [
                'Firstname' => $config['sender']['company'],
                'Streetname' => $config['sender']['address'],
                'CountryCode' => $config['sender']['country'],
                'PostCode' => $config['sender']['postal_code'],
                'City' => $config['sender']['city'],
                'Email' => $config['sender']['email'],
            ]],
            'Recipient' => ['Address' => [
                'Firstname' => $order->user->name,
                'Streetname' => $order->address,
                'CountryCode' => 'FR',
                'PostCode' => $order->postal_code,
                'City' => $order->city,
                'Email' => $order->user->email,
                'PhoneNo' => $this->formatPhone($order->user->phone),
            ]],
        ];
    }

    /**
     * Ajoute la requête envoyée (identifiants masqués) et le contenu brut
     * de la réponse au message d'erreur affiché dans le back-office, pour
     * pouvoir ajuster le code — ou transmettre un extrait exact à Mondial
     * Relay — sans avoir à reproduire l'appel ailleurs (l'API n'est pas
     * joignable depuis l'environnement de développement où ce code est
     * écrit).
     */
    protected function debugSuffix($response, string $requestXml, array $config): string
    {
        $maskedXml = str_replace(
            [$config['connect']['login'], $config['connect']['password']],
            ['***IDENTIFIANT MASQUÉ***', '***MOT DE PASSE MASQUÉ***'],
            $requestXml
        );

        return "\n\n--- Requête envoyée (identifiants masqués) ---\n".substr($maskedXml, 0, 2500)
            ."\n\n--- Réponse brute reçue ---\n".substr($response->body(), 0, 1500);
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

        // Numéro français local (ex. 0612345678) -> +33612345678
        return '+33'.ltrim($digits, '0');
    }
}
