<?php

namespace App\Services\Sms;

interface SmsSender
{
    /**
     * @param  string  $recipient  Numéro de téléphone français brut (ex. "0601020304" ou "+33601020304").
     * @param  string  $tag  Étiquette Brevo (visible dans leurs statistiques d'envoi) distinguant le type de SMS.
     */
    public function send(string $recipient, string $message, string $tag): void;
}
