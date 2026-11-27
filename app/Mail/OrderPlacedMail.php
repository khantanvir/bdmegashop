<?php

namespace App\Mail;

use App\Models\BdMegaShop\Order\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderPlacedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order->loadMissing(['orderProducts', 'orderAddress']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Order Confirmation - ' . $this->order->order_number . ' | BD Mega Shop',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order.placed',
            with: ['order' => $this->order],
        );
    }

    public function attachments(): array
    {
        $order = $this->order;

        return [
            Attachment::fromData(
                fn () => Pdf::loadView('bdmegashop.order.invoice-pdf', ['order' => $order])->output(),
                'Invoice-' . $order->order_number . '.pdf'
            )->withMime('application/pdf'),
        ];
    }
}
