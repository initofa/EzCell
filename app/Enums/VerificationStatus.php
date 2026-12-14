<?php

declare(strict_types=1);

namespace App\Enums;

enum VerificationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu verifikasi',
            self::Approved => 'Terverifikasi',
            self::Rejected => 'Ditolak',
        };
    }

    public function pillClass(): string
    {
        return match ($this) {
            self::Pending => 'status-pill--warning',
            self::Approved => 'status-pill--success',
            self::Rejected => 'status-pill--danger',
        };
    }
}
