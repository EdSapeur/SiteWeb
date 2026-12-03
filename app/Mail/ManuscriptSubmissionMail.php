<?php

namespace App\Mail;

use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ManuscriptSubmissionMail extends Mailable
{
    use Queueable, SerializesModels;

    public $theme = 'sapeur';

    public function __construct(
        public Manuscript $manuscript,
        public User $sender,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address('manuscrit@leseditionsdusapeur.fr', config('app.name')),
            replyTo: [new Address($this->sender->email, $this->sender->name)],
            subject: "Envoi manuscrit - Ref {$this->manuscript->ref} - Les éditions du sapeur",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.manuscript-submission',
            with: [
                'manuscript' => $this->manuscript,
                'sender' => $this->sender,
            ],
        );
    }

    public function attachments(): array
    {
        if (! $this->manuscript->file_path) {
            return [];
        }

        return [
            Attachment::fromStorageDisk('public', $this->manuscript->file_path)
                ->as('manuscrit-'.$this->manuscript->ref.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
