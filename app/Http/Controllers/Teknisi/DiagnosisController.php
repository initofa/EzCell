<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Concerns\HandlesServiceErrors;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEstimationRequest;
use App\Models\ServiceOrder;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class DiagnosisController extends Controller
{
    use HandlesServiceErrors;

    public function store(StoreEstimationRequest $request, ServiceOrder $order, OrderStatusService $orders): RedirectResponse
    {
        Gate::authorize('handle', $order);

        return $this->attempt(
            fn () => $orders->submitDiagnosis($order, $request->user(), $request->validated()),
            'Diagnosis dikirim ke customer untuk persetujuan (Approval Gate).',
        );
    }
}
