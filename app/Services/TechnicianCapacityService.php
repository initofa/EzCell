<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\VerificationStatus;
use App\Models\ServiceOrder;
use App\Models\TechnicianProfile;
use Illuminate\Support\Facades\DB;

/**
 * Kuota teknisi maksimal 2 order aktif (R3, K4).
 * Pengaman berlapis: DB::transaction + lockForUpdate + UPDATE atomik WHERE < 2 + CHECK 0..2.
 */
final class TechnicianCapacityService
{
    /** Pesan slot untuk teknisi. Return false jika penuh / tidak berhak. */
    public function reserve(int $technicianUserId): bool
    {
        return DB::transaction(function () use ($technicianUserId): bool {
            $profile = TechnicianProfile::query()
                ->where('user_id', $technicianUserId)
                ->lockForUpdate()
                ->first();

            if ($profile === null || $profile->verification_status !== VerificationStatus::Approved) {
                return false;
            }

            $affected = TechnicianProfile::query()
                ->where('id', $profile->id)
                ->where('active_orders_count', '<', TechnicianProfile::MAX_ACTIVE_ORDERS)
                ->increment('active_orders_count');

            return $affected === 1;
        });
    }

    /**
     * Lepas slot tepat 1x per order (idempoten via slot_released_at).
     * Return true hanya pada pemanggilan yang benar-benar melepas slot.
     */
    public function releaseForOrder(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId): bool {
            $order = ServiceOrder::query()->whereKey($orderId)->lockForUpdate()->first();

            if ($order === null
                || $order->slot_released_at !== null
                || $order->accepted_at === null
                || $order->technician_id === null) {
                return false;
            }

            TechnicianProfile::query()
                ->where('user_id', $order->technician_id)
                ->where('active_orders_count', '>', 0)
                ->decrement('active_orders_count');

            $order->forceFill(['slot_released_at' => now()])->save();

            return true;
        });
    }
}
