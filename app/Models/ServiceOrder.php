<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\HandoverMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Database\Factories\ServiceOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceOrder extends Model
{
    /** @use HasFactory<ServiceOrderFactory> */
    use HasFactory;

    public const int RESPONSE_TIMEOUT_MINUTES = 10; // K5

    protected $fillable = [
        'order_code', 'customer_id', 'technician_id', 'device_category_id', 'device_brand_model',
        'complaint_description', 'problem_photo', 'qc_photo', 'handover_method', 'pickup_address',
        'pickup_lat', 'pickup_lng', 'distance_km', 'delivery_fee', 'status', 'expires_at',
        'accepted_at', 'device_returned_at', 'slot_released_at', 'completed_at', 'cancelled_at', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'handover_method' => HandoverMethod::class,
            'pickup_lat' => 'float',
            'pickup_lng' => 'float',
            'distance_km' => 'float',
            'delivery_fee' => 'integer',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'device_returned_at' => 'datetime',
            'slot_released_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** URL memakai order_code (mis. ORD-20261213-001), bukan id berurutan. */
    public function getRouteKeyName(): string
    {
        return 'order_code';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id')->withTrashed();
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id')->withTrashed();
    }

    public function deviceCategory(): BelongsTo
    {
        return $this->belongsTo(DeviceCategory::class);
    }

    public function estimation(): HasOne
    {
        return $this->hasOne(OrderEstimation::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function warranty(): HasOne
    {
        return $this->hasOne(WarrantyReview::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('id');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    /** Order di radar: belum ada teknisi terpilih. */
    public function isAwaitingTechnician(): bool
    {
        return $this->status === OrderStatus::Diajukan && $this->technician_id === null;
    }

    public function isExpired(): bool
    {
        return $this->status === OrderStatus::Diajukan
            && $this->technician_id !== null
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    public function isReadyForPayment(): bool
    {
        return $this->status === OrderStatus::Diproses
            && $this->qc_photo !== null
            && $this->estimation?->approval_status === ApprovalStatus::Approved;
    }

    public function isPaid(): bool
    {
        return $this->payment?->payment_status === PaymentStatus::Settlement;
    }

    /** K4/K6: perangkat berada di tangan teknisi (perlu dikonfirmasi kembali). */
    public function hasDeviceInCustody(): bool
    {
        if ($this->device_returned_at !== null) {
            return false;
        }

        return match ($this->status) {
            OrderStatus::DijemputDiantar, OrderStatus::Diproses => true,
            OrderStatus::Dibatalkan => $this->estimation?->approval_status === ApprovalStatus::Rejected,
            default => false,
        };
    }
}
