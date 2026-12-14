<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ServiceOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/** Layar 8: e-receipt & sertifikat garansi (semua role terkait order). */
class ReceiptController extends Controller
{
    public function receipt(ServiceOrder $order): View
    {
        Gate::authorize('viewReceipt', $order);
        abort_unless($order->isPaid(), 404, 'E-receipt belum tersedia.');

        $order->load(['customer', 'technician.technicianProfile', 'deviceCategory', 'estimation', 'payment', 'warranty']);

        return view('receipts.show', ['order' => $order]);
    }

    public function warranty(ServiceOrder $order): View
    {
        Gate::authorize('viewReceipt', $order);

        $order->load(['customer', 'technician.technicianProfile', 'deviceCategory', 'warranty']);
        abort_if($order->warranty === null, 404, 'Sertifikat garansi belum terbit.');

        return view('warranty.show', ['order' => $order]);
    }
}
