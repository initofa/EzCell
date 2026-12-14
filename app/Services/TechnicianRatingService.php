<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class TechnicianRatingService
{
    /**
     * Rata-rata rating & jumlah ulasan per teknisi.
     *
     * @param  iterable<int>  $technicianIds
     * @return Collection<int, array{avg: float, total: int}>
     */
    public function forTechnicians(iterable $technicianIds): Collection
    {
        $ids = collect($technicianIds)->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return DB::table('warranties_reviews')
            ->join('service_orders', 'service_orders.id', '=', 'warranties_reviews.service_order_id')
            ->whereIn('service_orders.technician_id', $ids)
            ->whereNotNull('warranties_reviews.rating')
            ->groupBy('service_orders.technician_id')
            ->selectRaw('service_orders.technician_id as technician_id, AVG(warranties_reviews.rating) as avg_rating, COUNT(*) as total')
            ->get()
            ->mapWithKeys(fn ($r) => [(int) $r->technician_id => ['avg' => round((float) $r->avg_rating, 1), 'total' => (int) $r->total]]);
    }
}
