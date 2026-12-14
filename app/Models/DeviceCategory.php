<?php

namespace App\Models;

use Database\Factories\DeviceCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeviceCategory extends Model
{
    /** @use HasFactory<DeviceCategoryFactory> */
    use HasFactory;

    protected $fillable = ['device_type', 'damage_name', 'description', 'estimated_base_price', 'is_active'];

    protected function casts(): array
    {
        return [
            'estimated_base_price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class);
    }
}
