<?php

declare(strict_types=1);

namespace App\Enums;

enum ComplaintStatus: string
{
    case Open = 'open';
    case InReview = 'in_review';
    case Resolved = 'resolved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Terbuka',
            self::InReview => 'Ditinjau',
            self::Resolved => 'Selesai',
            self::Rejected => 'Ditolak',
        };
    }

    public function pillClass(): string
    {
        return match ($this) {
            self::Open => 'status-pill--warning',
            self::InReview => 'status-pill--info',
            self::Resolved => 'status-pill--success',
            self::Rejected => 'status-pill--danger',
        };
    }
}
