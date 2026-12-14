<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\ServiceOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('pantau-kuota-order'), 403);

        $status = OrderStatus::tryFrom((string) $request->query('status'));

        $orders = ServiceOrder::query()
            ->with(['customer', 'technician.technicianProfile', 'deviceCategory', 'payment'])
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders', ['orders' => $orders, 'status' => $status]);
    }
}
