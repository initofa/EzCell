<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TechnicianProfile extends Model
{
    public const int MAX_ACTIVE_ORDERS = 2;

    protected $fillable = [
        'user_id', 'workshop_name', 'workshop_address', 'verification_status',
        'verification_note', 'verified_at', 'verified_by', 'active_orders_count',
    ];

    protected function casts(): array
    {
        return [
            'verification_status' => VerificationStatus::class,
            'verified_at' => 'datetime',
            'active_orders_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TechnicianDocument::class);
    }

    public function isApproved(): bool
    {
        return $this->verification_status === VerificationStatus::Approved;
    }

    public function hasFreeSlot(): bool
    {
        return $this->active_orders_count < self::MAX_ACTIVE_ORDERS;
    }
}
