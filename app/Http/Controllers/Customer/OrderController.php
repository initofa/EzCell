<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Concerns\HandlesServiceErrors;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceOrderRequest;
use App\Models\DeviceCategory;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Services\OrderStatusService;
use App\Services\PrivateFileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    use HandlesServiceErrors;

    public function __construct(
        private readonly OrderStatusService $orders,
        private readonly PrivateFileService $files,
    ) {
    }

    public function create(Request $request): View
    {
        return view('customer.orders.create', [
            'categories' => DeviceCategory::query()->where('is_active', true)->orderBy('device_type')->orderBy('damage_name')->get(),
            'defaultAddress' => $request->user()->address,
        ]);
    }

    public function store(StoreServiceOrderRequest $request): RedirectResponse
    {
        $photoPath = $request->hasFile('problem_photo')
            ? $this->files->store($request->file('problem_photo'), 'problem-photos')
            : null;

        $order = $this->orders->createOrder($request->user(), $request->safe()->except('problem_photo'), $photoPath);

        return redirect()->route('customer.orders.radar', $order)
            ->with('status', 'Booking dibuat. Pilih teknisi dari radar di bawah.');
    }

    public function show(ServiceOrder $order): View
    {
        Gate::authorize('view', $order);

        $this->orders->expireIfNeeded($order); // K5 lazy check
        $order->refresh()->load([
            'deviceCategory', 'technician.technicianProfile', 'estimation', 'payment',
            'warranty', 'statusLogs.actor', 'complaints',
        ]);

        return view('customer.orders.show', ['order' => $order]);
    }

    public function radar(ServiceOrder $order): View|RedirectResponse
    {
        Gate::authorize('view', $order);

        $this->orders->expireIfNeeded($order);
        $order->refresh();

        if (! $order->isAwaitingTechnician()) {
            return redirect()->route('customer.orders.show', $order);
        }

        $order->load('deviceCategory');

        return view('customer.orders.radar', ['order' => $order]);
    }

    public function selectTechnician(Request $request, ServiceOrder $order): RedirectResponse
    {
        Gate::authorize('selectTechnician', $order);

        $data = $request->validate(['technician_id' => ['required', 'integer', 'exists:users,id']]);
        $technician = User::query()->findOrFail($data['technician_id']);

        try {
            $this->orders->selectTechnician($order, $technician, $request->user());
        } catch (\App\Services\InvalidOrderTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('customer.orders.show', $order)
            ->with('status', 'Permintaan dikirim. Teknisi punya '.config('ezcell.response_timeout_minutes', 10).' menit untuk merespons.');
    }

    public function cancel(Request $request, ServiceOrder $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:500']])['reason'] ?? null;

        return $this->attempt(
            fn () => $this->orders->cancelByCustomer($order, $request->user(), $reason),
            'Pesanan dibatalkan.',
        );
    }
}
