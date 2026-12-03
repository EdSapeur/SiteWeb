<?php

namespace App\Mail;

use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BirthdayMail extends Mailable
{
    use Queueable, SerializesModels;

    public $theme = 'sapeur';

    public function __construct(public User $user, public ?PromoCode $promoCode = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Joyeux anniversaire de la part des Éditions du Sapeur !',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.birthday',
            with: ['user' => $this->user, 'promoCode' => $this->promoCode],
        );
    }
}
