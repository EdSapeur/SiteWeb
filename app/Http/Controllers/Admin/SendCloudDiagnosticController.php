<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SendCloud\SendCloudClient;
use App\Services\SendCloud\SendCloudShipmentException;
use Illuminate\Http\Request;

/**
 * Page de diagnostic back-office, sans effet sur les commandes : aide à
 * retrouver les identifiants SendCloud à mettre dans .env
 * (SENDCLOUD_SENDER_ADDRESS_ID, SENDCLOUD_SHIPPING_OPTION_CODE,
 * SENDCLOUD_CONTRACT_ID) et à diagnostiquer un point relais rejeté par
 * SendCloud, en interrogeant directement leur API avec les identifiants
 * OAuth2 déjà en place. Ne fait que des appels en lecture.
 */
class SendCloudDiagnosticController extends Controller
{
    public function index()
    {
        return $this->render();
    }

    public function shippingOptions(Request $request)
    {
        $data = $request->validate([
            'from_postal_code' => ['required', 'string', 'max:20'],
            'to_postal_code' => ['required', 'string', 'max:20'],
            'weight' => ['required', 'numeric', 'min:0.01'],
        ]);

        return $this->render($data);
    }

    public function servicePoint(Request $request)
    {
        $data = $request->validate([
            'relay_id' => ['required', 'string', 'max:20'],
        ]);

        return $this->render(null, $data['relay_id']);
    }

    public function nearbyServicePoints(Request $request)
    {
        $data = $request->validate([
            'postal_code' => ['required', 'string', 'max:20'],
        ]);

        return $this->render(null, null, $data['postal_code']);
    }

    protected function render(?array $shippingFormValues = null, ?string $relayId = null, ?string $nearbyPostalCode = null): \Illuminate\View\View
    {
        $client = app(SendCloudClient::class);

        $senderAddresses = null;
        $senderAddressesError = null;

        try {
            $senderAddresses = $client->listSenderAddresses();
        } catch (SendCloudShipmentException $e) {
            $senderAddressesError = $e->getMessage();
        }

        $integrations = null;
        $integrationsError = null;

        try {
            $integrations = $client->listIntegrations();
        } catch (SendCloudShipmentException $e) {
            $integrationsError = $e->getMessage();
        }

        $shippingOptions = null;
        $shippingOptionsError = null;

        if ($shippingFormValues) {
            try {
                $shippingOptions = $client->listShippingOptions([
                    'from_country_code' => 'FR',
                    'to_country_code' => 'FR',
                    'from_postal_code' => $shippingFormValues['from_postal_code'],
                    'to_postal_code' => $shippingFormValues['to_postal_code'],
                    'parcels' => [
                        ['weight' => ['value' => (string) $shippingFormValues['weight'], 'unit' => 'kg']],
                    ],
                ]);
            } catch (SendCloudShipmentException $e) {
                $shippingOptionsError = $e->getMessage();
            }
        }

        $servicePointResults = null;
        $servicePointError = null;

        if ($relayId) {
            $rawId = $relayId;
            foreach (['FR-', 'FR'] as $prefix) {
                if (str_starts_with($rawId, $prefix)) {
                    $rawId = substr($rawId, strlen($prefix));
                    break;
                }
            }
            // Mondial Relay stocke ses identifiants paddés sur 6 chiffres
            // ("032510", "008813"), mais SendCloud les connaît avec
            // exactement UN caractère de moins ("32510", "08813") — pas
            // "tous les zéros de tête retirés" (ltrim aurait donné "8813"
            // pour "008813", ce qui a fait échouer une génération
            // d'étiquette en test réel). Voir carrierServicePointId() dans
            // SendCloudClient pour la règle exacte utilisée en production
            // — les autres variantes restent testées ici à titre de
            // comparaison.
            $droppedFirstChar = strlen($rawId) === 6 ? substr($rawId, 1) : $rawId;
            $strippedAllZeros = ltrim($rawId, '0') ?: '0';
            $variants = array_unique([$rawId, 'FR-'.$rawId, 'FR'.$rawId, 'FR'.$droppedFirstChar, 'FR'.$strippedAllZeros]);

            try {
                $servicePointResults = [];
                foreach ($variants as $variant) {
                    $servicePointResults[$variant] = $client->findServicePoint($variant);
                }
            } catch (SendCloudShipmentException $e) {
                $servicePointError = $e->getMessage();
            }
        }

        $nearbyServicePoints = null;
        $nearbyServicePointsError = null;

        if ($nearbyPostalCode) {
            try {
                $nearbyServicePoints = $client->searchNearbyServicePoints($nearbyPostalCode);
            } catch (SendCloudShipmentException $e) {
                $nearbyServicePointsError = $e->getMessage();
            }
        }

        return view('admin.sendcloud-diagnostic', [
            'senderAddresses' => $senderAddresses,
            'senderAddressesError' => $senderAddressesError,
            'integrations' => $integrations,
            'integrationsError' => $integrationsError,
            'shippingOptions' => $shippingOptions,
            'shippingOptionsError' => $shippingOptionsError,
            'shippingFormValues' => $shippingFormValues ?? ['from_postal_code' => '70200', 'to_postal_code' => '75007', 'weight' => '0.3'],
            'configuredShippingOptionCode' => config('services.sendcloud.shipping_option_code'),
            'configuredContractId' => config('services.sendcloud.contract_id'),
            'servicePointResults' => $servicePointResults,
            'servicePointError' => $servicePointError,
            'relayId' => $relayId,
            'nearbyServicePoints' => $nearbyServicePoints,
            'nearbyServicePointsError' => $nearbyServicePointsError,
            'nearbyPostalCode' => $nearbyPostalCode ?? '70200',
        ]);
    }
}
