<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DailyStatsMail extends Mailable
{
    use Queueable, SerializesModels;

    public $theme = 'sapeur';

    public function __construct(
        public Carbon $date,
        public Collection $loginLogs,
        public Collection $nouveauxComptes,
        public Collection $commandesSite,
        public Collection $commandesHorsSitePayees,
        public Collection $commandesHorsSiteOffertes,
        public Collection $commentaires,
        public ?string $origin = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address('ne_pas_repondre@leseditionsdusapeur.fr', config('app.name')),
            to: [new Address('ne_pas_repondre@leseditionsdusapeur.fr')],
            subject: 'Statistiques - '.$this->date->translatedFormat('d/m/Y'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.daily-stats',
            with: [
                'date' => $this->date,
                'loginLogs' => $this->loginLogs,
                'nouveauxComptes' => $this->nouveauxComptes,
                'commandesSite' => $this->commandesSite,
                'commandesHorsSitePayees' => $this->commandesHorsSitePayees,
                'commandesHorsSiteOffertes' => $this->commandesHorsSiteOffertes,
                'commentaires' => $this->commentaires,
                'origin' => $this->origin,
            ],
        );
    }
}
