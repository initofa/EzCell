<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\FinanceReportService;
use Illuminate\Contracts\View\View;

class FinanceController extends Controller
{
    public function index(FinanceReportService $report): View
    {
        abort_unless(request()->user()->can('laporan-keuangan'), 403);

        return view('admin.finance', [
            'kpis' => $report->kpis(),
            'monthly' => $report->monthlyCommission(),
            'payments' => Payment::query()
                ->with(['order.customer', 'order.technician'])
                ->where('payment_status', PaymentStatus::Settlement->value)
                ->latest('paid_at')
                ->limit(50)
                ->get(),
        ]);
    }
}
