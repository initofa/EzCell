<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ServiceOrder;
use App\Services\InvalidOrderTransition;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    /** Buat Snap token (server-side). Dipanggil via fetch dari tombol "Bayar Sekarang". */
    public function store(ServiceOrder $order): JsonResponse
    {
        Gate::authorize('pay', $order);
        abort_unless(request()->user()->can('bayar-midtrans'), 403);

        try {
            $payment = $this->payments->initiate($order);
        } catch (InvalidOrderTransition $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Gagal menghubungi Midtrans. Coba beberapa saat lagi.'], 502);
        }

        return response()->json([
            'snap_token' => $payment->snap_token,
            'midtrans_order_id' => $payment->midtrans_order_id,
            'client_key' => config('services.midtrans.client_key'),
            'snap_js' => config('services.midtrans.is_production')
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js',
        ]);
    }

    /**
     * Sinkron status ke Midtrans (server-to-server) untuk lingkungan lokal tanpa tunnel (R6).
     * Status lunas tetap hanya berasal dari Midtrans, bukan dari browser (R5).
     */
    public function sync(ServiceOrder $order): RedirectResponse
    {
        Gate::authorize('pay', $order);

        $order->load('payment');
        if ($order->payment === null) {
            return back()->with('error', 'Belum ada transaksi pembayaran untuk pesanan ini.');
        }

        try {
            [$code, $message] = $this->payments->syncFromGateway($order->payment);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal memeriksa status ke Midtrans.');
        }

        return $code === 200
            ? back()->with('status', 'Status pembayaran diperbarui dari Midtrans.')
            : back()->with('error', 'Midtrans: '.$message);
    }
}
