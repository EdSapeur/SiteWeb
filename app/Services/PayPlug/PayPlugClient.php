<?php

namespace App\Services\PayPlug;

use Illuminate\Support\Facades\Http;

/**
 * Paiement en ligne via l'API REST PayPlug (v1), en remplacement de
 * PayPal. Contrairement à PayPal (bouton JS + capture en AJAX sur la
 * même page), PayPlug fonctionne par redirection : on crée le paiement
 * côté serveur, le client est envoyé sur la page de paiement hébergée
 * par PayPlug, puis revient sur le site — voir
 * CheckoutController::createPayPlugPayment()/payplugRetour()/payplugNotifier().
 *
 * Authentification par clé secrète unique (pas d'échange de jeton comme
 * PayPal) : son préfixe ("sk_test_" ou "sk_live_") détermine lui-même le
 * mode test/production, il n'y a donc rien d'autre à configurer — voir
 * PAYPLUG_SECRET_KEY dans le LISEZ-MOI livré avec cette fonctionnalité.
 *
 * Les noms exacts de champs ci-dessous suivent la documentation PayPlug
 * (docs.payplug.com/api) telle que connue au moment de l'écriture ;
 * n'ayant pas pu revérifier cette documentation en direct au moment
 * d'écrire ce code, un premier essai avec une vraie clé de test est
 * nécessaire pour confirmer — en cas d'écart, l'exception ci-dessous
 * inclut toujours la réponse brute de PayPlug pour corriger rapidement.
 */
class PayPlugClient
{
    protected const BASE_URL = 'https://api.payplug.com/v1';

    /**
     * @param  array{email: string, first_name: ?string, last_name: ?string}  $customer
     * @return array{id: string, payment_url: string}
     */
    public function createPayment(
        float $amount,
        array $customer,
        string $returnUrl,
        string $cancelUrl,
        string $notificationUrl,
        array $metadata = [],
        string $currency = 'EUR'
    ): array {
        $secretKey = $this->assertConfigured();

        $response = Http::withToken($secretKey)->post(self::BASE_URL.'/payments', [
            // PayPlug attend le montant en centimes (plus petite unité de
            // la devise), pas en euros.
            'amount' => (int) round($amount * 100),
            'currency' => $currency,
            'customer' => array_filter([
                'email' => $customer['email'],
                'first_name' => $customer['first_name'] ?? null,
                'last_name' => $customer['last_name'] ?? null,
            ]),
            'hosted_payment' => [
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
            ],
            'notification_url' => $notificationUrl,
            'metadata' => $metadata,
        ]);

        if ($response->failed()) {
            throw new PayPlugPaymentException(
                "Échec de la création du paiement PayPlug (HTTP {$response->status()})."
                .$this->debugSuffix($response)
            );
        }

        $id = $response->json('id');
        $paymentUrl = $response->json('hosted_payment.payment_url');

        if (! $id || ! $paymentUrl) {
            throw new PayPlugPaymentException(
                "Réponse inattendue de PayPlug : identifiant ou URL de paiement manquant."
                .$this->debugSuffix($response)
            );
        }

        return ['id' => $id, 'payment_url' => $paymentUrl];
    }

    /**
     * Revérifie toujours l'état réel du paiement par un appel serveur à
     * serveur — jamais uniquement sur la foi d'un paramètre d'URL ou du
     * corps d'une notification, ceux-ci ne servent que de déclencheur
     * (voir CheckoutController::payplugRetour()/payplugNotifier()).
     */
    public function isPaid(string $paymentId): bool
    {
        $secretKey = $this->assertConfigured();

        $response = Http::withToken($secretKey)->get(self::BASE_URL."/payments/{$paymentId}");

        if ($response->failed()) {
            throw new PayPlugPaymentException(
                "Échec de la vérification du paiement PayPlug {$paymentId} (HTTP {$response->status()})."
                .$this->debugSuffix($response)
            );
        }

        return (bool) $response->json('is_paid');
    }

    protected function assertConfigured(): string
    {
        $secretKey = config('services.payplug.secret_key');

        if (empty($secretKey)) {
            throw new PayPlugPaymentException('Configuration PayPlug manquante : secret_key.');
        }

        return $secretKey;
    }

    protected function debugSuffix($response): string
    {
        return "\n\n--- Réponse brute reçue ---\n".substr($response->body(), 0, 1500);
    }
}
