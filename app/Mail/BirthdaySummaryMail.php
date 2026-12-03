<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class BirthdaySummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    public $theme = 'sapeur';

    /**
     * @param  Collection<int, array{user: \App\Models\User, promoCode: \App\Models\PromoCode, emailSent: bool}>  $recap
     */
    public function __construct(
        public Collection $recap,
        public int $emailsSent,
        public ?string $origin = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address('ne_pas_repondre@leseditionsdusapeur.fr', config('app.name')),
            to: [new Address('ne_pas_repondre@leseditionsdusapeur.fr')],
            subject: "Récapitulatif des anniversaires du {$this->now()} — {$this->recap->count()} client(s)",
        );
    }

    protected function now(): string
    {
        return now()->translatedFormat('d/m/Y');
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.birthday-summary',
            with: [
                'recap' => $this->recap,
                'emailsSent' => $this->emailsSent,
                'origin' => $this->origin,
            ],
        );
    }
}
