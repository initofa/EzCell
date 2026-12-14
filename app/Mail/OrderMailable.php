<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ServiceOrder;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Dasar semua email transaksi EzCell. Relasi di-load di sini agar aman dari lazy loading (N+1). */
abstract class OrderMailable extends Mailable
{
    public function __construct(public ServiceOrder $order)
    {
        $this->order->loadMissing(['customer', 'technician', 'deviceCategory', 'estimation', 'payment']);
    }

    abstract protected function subjectLine(): string;

    abstract protected function markdownView(): string;

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine().' ('.$this->order->order_code.')');
    }

    public function content(): Content
    {
        return new Content(markdown: $this->markdownView());
    }
}
