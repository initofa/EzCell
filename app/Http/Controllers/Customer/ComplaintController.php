<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreComplaintRequest;
use App\Models\Complaint;
use App\Models\ServiceOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** K9: customer melaporkan kendala; Admin menanganinya. */
class ComplaintController extends Controller
{
    public function store(StoreComplaintRequest $request, ServiceOrder $order): RedirectResponse
    {
        Gate::authorize('complain', $order);

        Complaint::query()->create([
            'service_order_id' => $order->id,
            'reporter_id' => $request->user()->id,
            'description' => $request->validated('description'),
            'status' => ComplaintStatus::Open,
        ]);

        return back()->with('status', 'Komplain terkirim. Admin akan meninjau laporan Anda.');
    }
}
