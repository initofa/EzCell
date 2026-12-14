<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ServiceOrder;

final class StatusChangedMail extends OrderMailable
{
    public function __construct(ServiceOrder $order, public string $headline, public string $body)
    {
        parent::__construct($order);
    }

    protected function subjectLine(): string
    {
        return $this->headline;
    }

    protected function markdownView(): string
    {
        return 'emails.status-changed';
    }
}
