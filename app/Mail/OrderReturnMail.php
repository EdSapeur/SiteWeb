<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderReturnMail extends Mailable
{
    use Queueable, SerializesModels;

    public $theme = 'sapeur';

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address('retour@leseditionsdusapeur.fr', config('app.name')),
            replyTo: [new Address('retour@leseditionsdusapeur.fr', config('app.name'))],
            subject: "Retour de votre commande {$this->order->ref} — Les Éditions du Sapeur",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.order-return',
            with: ['order' => $this->order],
        );
    }
}
