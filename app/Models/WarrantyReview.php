<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarrantyReview extends Model
{
    protected $table = 'warranties_reviews';

    protected $fillable = [
        'service_order_id', 'warranty_code', 'warranty_days', 'valid_until',
        'rating', 'review_text', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'warranty_days' => 'integer',
            'valid_until' => 'date',
            'rating' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function isActive(): bool
    {
        return $this->valid_until->endOfDay()->isFuture();
    }
}
