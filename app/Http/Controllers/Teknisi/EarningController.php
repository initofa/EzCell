<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teknisi;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class EarningController extends Controller
{
    public function index(Request $request): View
    {
        $payments = Payment::query()
            ->with(['order.deviceCategory'])
            ->where('payment_status', PaymentStatus::Settlement->value)
            ->whereHas('order', fn ($q) => $q->where('technician_id', $request->user()->id))
            ->latest('paid_at')
            ->get();

        return view('teknisi.earnings', [
            'payments' => $payments,
            'totalEarning' => (int) $payments->sum('technician_earning'),
            'totalGross' => (int) $payments->sum('gross_amount'),
        ]);
    }
}
