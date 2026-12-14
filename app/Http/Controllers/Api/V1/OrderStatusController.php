<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceOrderResource;
use App\Models\ServiceOrder;
use App\Services\OrderStatusService;
use Illuminate\Support\Facades\Gate;

/** GET /api/v1/orders/{order}/status : polling status (lazy expiration K5 dijalankan di sini). */
class OrderStatusController extends Controller
{
    public function __invoke(ServiceOrder $order, OrderStatusService $orders): ServiceOrderResource
    {
        Gate::authorize('view', $order);

        $orders->expireIfNeeded($order);
        $order->refresh()->load(['estimation', 'payment']);

        return new ServiceOrderResource($order);
    }
}
