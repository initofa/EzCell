<?php

declare(strict_types=1);

namespace App\Mail;

final class OrderConfirmedMail extends OrderMailable
{
    protected function subjectLine(): string
    {
        return 'Teknisi menerima pesanan Anda';
    }

    protected function markdownView(): string
    {
        return 'emails.order-confirmed';
    }
}
