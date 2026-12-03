<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends VerifyEmail
{
    protected function buildMailMessage($url)
    {
        return (new MailMessage)
            ->subject('Confirmez votre adresse e-mail — Les Éditions du Sapeur')
            ->greeting('Bienvenue !')
            ->line("Merci d'avoir créé un compte sur Les Éditions du Sapeur.")
            ->line("Pour pouvoir passer commande, confirmez d'abord votre adresse e-mail en cliquant sur le bouton ci-dessous.")
            ->action('Confirmer mon adresse e-mail', $url)
            ->line('Ce lien expire dans 60 minutes.')
            ->line("Si vous n'êtes pas à l'origine de la création de ce compte, vous pouvez ignorer cet e-mail.")
            ->salutation('Les Éditions du Sapeur')
            ->theme('sapeur');
    }
}
