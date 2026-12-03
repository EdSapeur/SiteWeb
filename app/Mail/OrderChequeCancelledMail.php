<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderChequeCancelledMail extends Mailable
{
    use Queueable, SerializesModels;

    public $theme = 'sapeur';

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Commande {$this->order->ref} annulée — chèque non reçu — Les Éditions du Sapeur",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.order-cheque-cancelled',
            with: ['order' => $this->order],
        );
    }
}
