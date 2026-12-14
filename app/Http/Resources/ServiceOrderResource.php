<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ServiceOrder */
class ServiceOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'order_code' => $this->order_code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'step_index' => $this->status->stepIndex(),
            'awaiting_technician' => $this->isAwaitingTechnician(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'seconds_left' => $this->expires_at && $this->status->value === 'DIAJUKAN'
                ? max(0, (int) now()->diffInSeconds($this->expires_at, false))
                : null,
            'handover_method' => $this->handover_method->value,
            'delivery_fee' => $this->delivery_fee,
            'distance_km' => $this->distance_km,
            'ready_for_payment' => $this->isReadyForPayment(),
            'paid' => $this->isPaid(),
            'estimation' => $this->whenLoaded('estimation', fn () => $this->estimation ? [
                'approval_status' => $this->estimation->approval_status->value,
                'service_fee' => $this->estimation->service_fee,
                'sparepart_fee' => $this->estimation->sparepart_fee,
                'platform_service_fee' => $this->estimation->platform_service_fee,
                'total_amount' => $this->estimation->total_amount,
            ] : null),
            'payment_status' => $this->whenLoaded('payment', fn () => $this->payment?->payment_status->value),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
