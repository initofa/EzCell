<?php

declare(strict_types=1);

namespace App\Support;

final class Format
{
    /** Integer Rupiah -> "Rp240.055" */
    public static function rupiah(int|float|null $amount): string
    {
        return 'Rp'.number_format((int) round((float) ($amount ?? 0)), 0, ',', '.');
    }

    public static function km(float|int|string|null $km): string
    {
        return number_format((float) ($km ?? 0), 1, ',', '.').' km';
    }
}
