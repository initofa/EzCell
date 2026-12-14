<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Concerns\HandlesServiceErrors;
use App\Http\Controllers\Controller;
use App\Models\ServiceOrder;
use App\Services\OrderStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    use HandlesServiceErrors;

    public function __construct(private readonly OrderStatusService $orders)
    {
    }

    public function show(ServiceOrder $order): View
    {
        Gate::authorize('view', $order);

        $this->orders->expireIfNeeded($order);
        $order->refresh();
        Gate::authorize('view', $order); // teknisi bisa kehilangan akses jika order kembali ke radar

        $order->load(['deviceCategory', 'customer', 'estimation', 'payment', 'statusLogs.actor']);

        return view('teknisi.orders.show', ['order' => $order]);
    }

    public function accept(Request $request, ServiceOrder $order): RedirectResponse
    {
        abort_unless($request->user()->can('terima-order-service'), 403);
        Gate::authorize('handle', $order);

        return $this->attempt(fn () => $this->orders->acceptOrder($order, $request->user()), 'Order diterima. Slot kuota Anda bertambah.');
    }

    public function reject(Request $request, ServiceOrder $order): RedirectResponse
    {
        abort_unless($request->user()->can('terima-order-service'), 403);
        Gate::authorize('handle', $order);

        try {
            $this->orders->rejectOrder($order, $request->user());
        } catch (\App\Services\InvalidOrderTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('teknisi.dashboard')->with('status', 'Order ditolak dan dikembalikan ke radar customer.');
    }

    public function receive(Request $request, ServiceOrder $order): RedirectResponse
    {
        Gate::authorize('handle', $order);

        return $this->attempt(fn () => $this->orders->markDeviceReceived($order, $request->user()), 'Perangkat ditandai sudah diterima. Silakan lakukan diagnosis.');
    }

    public function returned(Request $request, ServiceOrder $order): RedirectResponse
    {
        Gate::authorize('handle', $order);

        return $this->attempt(fn () => $this->orders->confirmDeviceReturned($order, $request->user()), 'Pengembalian perangkat dikonfirmasi.');
    }
}
