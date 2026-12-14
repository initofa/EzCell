<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Concerns\HandlesServiceErrors;
use App\Http\Controllers\Controller;
use App\Models\ServiceOrder;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Approval Gate: Setujui / Tolak estimasi biaya (K6). */
class EstimationController extends Controller
{
    use HandlesServiceErrors;

    public function __construct(private readonly OrderStatusService $orders)
    {
    }

    public function approve(Request $request, ServiceOrder $order): RedirectResponse
    {
        return $this->respond($request, $order, true, 'Estimasi disetujui. Teknisi akan mulai memperbaiki perangkat Anda.');
    }

    public function reject(Request $request, ServiceOrder $order): RedirectResponse
    {
        return $this->respond($request, $order, false, 'Estimasi ditolak tanpa biaya. Perangkat akan dikembalikan oleh teknisi.');
    }

    private function respond(Request $request, ServiceOrder $order, bool $approve, string $message): RedirectResponse
    {
        abort_unless($request->user()->can('setujui-estimasi'), 403);

        $order->load('estimation');
        abort_if($order->estimation === null, 404);
        Gate::authorize('respond', $order->estimation);

        return $this->attempt(fn () => $this->orders->respondEstimation($order, $request->user(), $approve), $message);
    }
}
