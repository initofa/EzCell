<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Diajukan = 'DIAJUKAN';
    case Dikonfirmasi = 'DIKONFIRMASI';
    case DijemputDiantar = 'DIJEMPUT_DIANTAR';
    case Diproses = 'DIPROSES';
    case Selesai = 'SELESAI';
    case Bergaransi = 'BERGARANSI';
    case Dibatalkan = 'DIBATALKAN';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Dikonfirmasi => 'Dikonfirmasi',
            self::DijemputDiantar => 'Dijemput atau Diantar',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
            self::Bergaransi => 'Bergaransi',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Indeks pada stepper 6 status (0-5). DIBATALKAN dianggap berhenti di tahap Diproses (3). */
    public function stepIndex(): int
    {
        return match ($this) {
            self::Diajukan => 0,
            self::Dikonfirmasi => 1,
            self::DijemputDiantar => 2,
            self::Diproses, self::Dibatalkan => 3,
            self::Selesai => 4,
            self::Bergaransi => 5,
        };
    }

    public function pillClass(): string
    {
        return match ($this) {
            self::Diajukan => 'status-pill--warning',
            self::Dikonfirmasi, self::DijemputDiantar, self::Diproses => 'status-pill--info',
            self::Selesai, self::Bergaransi => 'status-pill--success',
            self::Dibatalkan => 'status-pill--danger',
        };
    }

    /** Status yang masih berjalan (belum final). */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::Bergaransi, self::Dibatalkan], true);
    }

    /**
     * State machine: transisi yang sah (PRD 6.1).
     *
     * @return list<self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Diajukan => [self::Dikonfirmasi, self::Dibatalkan],
            self::Dikonfirmasi => [self::DijemputDiantar, self::Dibatalkan],
            self::DijemputDiantar => [self::Diproses, self::Dibatalkan],
            self::Diproses => [self::Selesai, self::Dibatalkan],
            self::Selesai => [self::Bergaransi],
            self::Bergaransi, self::Dibatalkan => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }
}
