<?php

declare(strict_types=1);

namespace App\Enums;

enum DocumentType: string
{
    case Ktp = 'ktp';
    case Sertifikat = 'sertifikat';
    case FotoWorkshop = 'foto_workshop';

    public function label(): string
    {
        return match ($this) {
            self::Ktp => 'KTP',
            self::Sertifikat => 'Sertifikat keahlian',
            self::FotoWorkshop => 'Foto workshop',
        };
    }
}
