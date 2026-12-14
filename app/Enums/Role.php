<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Customer = 'customer';
    case Teknisi = 'teknisi';

    /** Role yang boleh dipilih di form registrasi publik (whitelist; admin tidak ada). */
    public static function registrable(): array
    {
        return [self::Customer->value, self::Teknisi->value];
    }

    /** Permission Spatie per role (PRD 4.2). */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => ['verifikasi-teknisi', 'kelola-master-data', 'pantau-kuota-order', 'laporan-keuangan', 'kelola-pengguna', 'tangani-komplain'],
            self::Customer => ['buat-order-service', 'pilih-metode-antar', 'setujui-estimasi', 'bayar-midtrans', 'beri-ulasan'],
            self::Teknisi => ['kelola-status-online', 'terima-order-service', 'input-diagnosis-biaya', 'update-progres-qc'],
        };
    }
}
