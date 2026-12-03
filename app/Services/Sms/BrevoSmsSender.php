<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class BrevoSmsSender implements SmsSender
{
    public function send(string $recipient, string $message, string $tag): void
    {
        $apiKey = config('services.brevo.sms_api_key');

        if (! $apiKey) {
            throw new RuntimeException('BREVO_SMS_API_KEY manquant — impossible d\'envoyer le SMS.');
        }

        $response = Http::withHeaders([
            'api-key' => $apiKey,
            'Content-Type' => 'application/json',
        ])->timeout(10)->post('https://api.brevo.com/v3/transactionalSMS/send', [
            'sender' => config('services.brevo.sms_sender', 'Sapeur'),
            'recipient' => PhoneNumber::toBrevoRecipient($recipient),
            'content' => $message,
            'tag' => $tag,
            'type' => 'transactional',
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Échec de l\'envoi du SMS Brevo : '.$response->body());
        }
    }
}
