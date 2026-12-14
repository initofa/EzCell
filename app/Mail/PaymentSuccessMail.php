<?php

declare(strict_types=1);

namespace App\Mail;

final class PaymentSuccessMail extends OrderMailable
{
    protected function subjectLine(): string
    {
        return 'Pembayaran berhasil';
    }

    protected function markdownView(): string
    {
        return 'emails.payment-success';
    }
}
