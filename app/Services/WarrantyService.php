<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ServiceOrder;
use App\Models\WarrantyReview;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

final class WarrantyService
{
    /** Terbitkan sertifikat garansi (idempoten per order). */
    public function issueFor(ServiceOrder $order): WarrantyReview
    {
        $existing = WarrantyReview::query()->where('service_order_id', $order->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        $days = (int) config('ezcell.warranty_days', 30);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                return WarrantyReview::query()->create([
                    'service_order_id' => $order->id,
                    'warranty_code' => $this->generateCode(),
                    'warranty_days' => $days,
                    'valid_until' => now()->addDays($days)->toDateString(),
                ]);
            } catch (UniqueConstraintViolationException) {
                // kode bentrok atau race issue ganda: coba ambil yang sudah ada, kalau tidak ada ulangi
                $found = WarrantyReview::query()->where('service_order_id', $order->id)->first();
                if ($found !== null) {
                    return $found;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat kode garansi unik.');
    }

    private function generateCode(): string
    {
        return 'WRT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }
}
