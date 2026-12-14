<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Settlement = 'settlement';
    case Expire = 'expire';
    case Cancel = 'cancel';
    case Deny = 'deny';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu pembayaran',
            self::Settlement => 'Lunas',
            self::Expire => 'Kedaluwarsa',
            self::Cancel => 'Dibatalkan',
            self::Deny => 'Ditolak',
        };
    }

    public function pillClass(): string
    {
        return match ($this) {
            self::Pending => 'status-pill--warning',
            self::Settlement => 'status-pill--success',
            self::Expire, self::Cancel, self::Deny => 'status-pill--danger',
        };
    }

    /** Status yang membolehkan percobaan bayar ulang (K7). */
    public function isRetryable(): bool
    {
        return in_array($this, [self::Expire, self::Cancel, self::Deny], true);
    }
}
