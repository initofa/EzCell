<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'service_order_id', 'midtrans_order_id', 'snap_token', 'gross_amount', 'platform_fee',
        'technician_earning', 'payment_type', 'payment_status', 'paid_at', 'raw_payload',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'integer',
            'platform_fee' => 'integer',
            'technician_earning' => 'integer',
            'payment_status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'raw_payload' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function isSettled(): bool
    {
        return $this->payment_status === PaymentStatus::Settlement;
    }
}
