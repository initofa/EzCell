<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ServiceOrder;
use App\Services\OrderStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, OrderStatusService $orders): View
    {
        $user = $request->user();
        $orders->expireStale(customerId: $user->id); // K5 lazy check

        $all = ServiceOrder::query()
            ->with(['deviceCategory', 'technician.technicianProfile', 'estimation', 'payment'])
            ->where('customer_id', $user->id)
            ->latest('id')
            ->get();

        return view('customer.dashboard', [
            'activeOrders' => $all->filter(fn (ServiceOrder $o) => $o->status->isOpen())->values(),
            'historyOrders' => $all->reject(fn (ServiceOrder $o) => $o->status->isOpen())->values(),
        ]);
    }
}
