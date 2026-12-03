<?php

namespace App\Mail;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $theme = 'sapeur';

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            bcc: [new Address('achat@leseditionsdusapeur.fr')],
            subject: "Confirmation de votre commande {$this->order->ref} — Les Éditions du Sapeur",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.order-confirmation',
            with: ['order' => $this->order],
        );
    }

    public function attachments(): array
    {
        $pdf = Pdf::loadView('pdf.invoice', ['order' => $this->order]);

        return [
            Attachment::fromData(fn () => $pdf->output(), "facture-{$this->order->ref}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
