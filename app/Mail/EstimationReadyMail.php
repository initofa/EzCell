<?php

declare(strict_types=1);

namespace App\Mail;

final class EstimationReadyMail extends OrderMailable
{
    protected function subjectLine(): string
    {
        return 'Estimasi biaya menunggu persetujuan Anda';
    }

    protected function markdownView(): string
    {
        return 'emails.estimation-ready';
    }
}
