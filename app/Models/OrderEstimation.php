<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderEstimation extends Model
{
    protected $fillable = [
        'service_order_id', 'diagnosis_note', 'service_fee', 'sparepart_fee',
        'platform_service_fee', 'total_amount', 'approval_status', 'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'service_fee' => 'integer',
            'sparepart_fee' => 'integer',
            'platform_service_fee' => 'integer',
            'total_amount' => 'integer',
            'approval_status' => ApprovalStatus::class,
            'responded_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }
}
