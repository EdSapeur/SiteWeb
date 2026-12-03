<?php

namespace App\Mail;

use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewReleaseMail extends Mailable
{
    use Queueable, SerializesModels;

    public $theme = 'sapeur';

    public function __construct(public User $user, public BlogPost $post) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address('ne_pas_repondre@leseditionsdusapeur.fr', config('app.name')),
            subject: "Nouveauté — {$this->post->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.new-release',
            with: ['user' => $this->user, 'post' => $this->post],
        );
    }
}
