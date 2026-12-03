<?php

namespace App\Mail;

use App\Models\BlogPost;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class NewReleaseSummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    public $theme = 'sapeur';

    /**
     * @param  Collection<int, array{user: \App\Models\User, emailSent: bool}>  $recap
     */
    public function __construct(
        public ?BlogPost $post,
        public Collection $recap,
        public int $emailsSent,
        public ?string $origin = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address('ne_pas_repondre@leseditionsdusapeur.fr', config('app.name')),
            to: [new Address('ne_pas_repondre@leseditionsdusapeur.fr')],
            subject: $this->post
                ? "Bilan alerte Nouveauté — {$this->post->title}"
                : 'Bilan alerte Nouveauté — aucune nouveauté',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.new-release-summary',
            with: [
                'post' => $this->post,
                'recap' => $this->recap,
                'emailsSent' => $this->emailsSent,
                'origin' => $this->origin,
            ],
        );
    }
}
