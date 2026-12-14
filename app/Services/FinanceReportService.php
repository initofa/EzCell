<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\ServiceOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** KPI & laporan komisi Admin (Modul 7). Semua nominal integer Rupiah. */
final class FinanceReportService
{
    /** @return array{total_orders:int, active_orders:int, completed_orders:int, cancelled_orders:int, gmv:int, commission:int, technician_payout:int, open_complaints:int} */
    public function kpis(): array
    {
        $settled = Payment::query()->where('payment_status', PaymentStatus::Settlement->value);

        return [
            'total_orders' => ServiceOrder::query()->count(),
            'active_orders' => ServiceOrder::query()->whereNotIn('status', [OrderStatus::Bergaransi->value, OrderStatus::Dibatalkan->value])->count(),
            'completed_orders' => ServiceOrder::query()->where('status', OrderStatus::Bergaransi->value)->count(),
            'cancelled_orders' => ServiceOrder::query()->where('status', OrderStatus::Dibatalkan->value)->count(),
            'gmv' => (int) (clone $settled)->sum('gross_amount'),
            'commission' => (int) (clone $settled)->sum('platform_fee'),
            'technician_payout' => (int) (clone $settled)->sum('technician_earning'),
            'open_complaints' => DB::table('complaints')->whereIn('status', ['open', 'in_review'])->count(),
        ];
    }

    /**
     * Rekap per bulan (dikelompokkan di PHP agar kompatibel MySQL/PostgreSQL/SQLite).
     *
     * @return Collection<string, array{month:string, transactions:int, gmv:int, commission:int, payout:int}>
     */
    public function monthlyCommission(int $months = 12): Collection
    {
        return Payment::query()
            ->where('payment_status', PaymentStatus::Settlement->value)
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', now()->startOfMonth()->subMonths($months - 1))
            ->get(['gross_amount', 'platform_fee', 'technician_earning', 'paid_at'])
            ->groupBy(fn (Payment $p) => $p->paid_at->format('Y-m'))
            ->map(fn (Collection $rows, string $month) => [
                'month' => $month,
                'transactions' => $rows->count(),
                'gmv' => (int) $rows->sum('gross_amount'),
                'commission' => (int) $rows->sum('platform_fee'),
                'payout' => (int) $rows->sum('technician_earning'),
            ])
            ->sortKeysDesc();
    }
}
