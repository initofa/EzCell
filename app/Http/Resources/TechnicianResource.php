<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\HandoverMethod;
use App\Services\FeeCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Kartu kandidat teknisi di radar. Resource = ['user' => User, 'distance_km' => float,
 * 'rating' => ?array, 'method' => HandoverMethod].
 */
class TechnicianResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $this->resource['user'];
        $profile = $user->technicianProfile;
        $method = $this->resource['method'] ?? HandoverMethod::PickupDelivery;
        $rating = $this->resource['rating'] ?? null;

        return [
            'id' => $user->id,
            'owner_name' => $user->name,
            'workshop_name' => $profile->workshop_name,
            'workshop_address' => $profile->workshop_address,
            'latitude' => $user->latitude,
            'longitude' => $user->longitude,
            'distance_km' => $this->resource['distance_km'],
            'delivery_fee' => app(FeeCalculatorService::class)->calculateDeliveryFee($this->resource['distance_km'], $method),
            'active_orders_count' => $profile->active_orders_count,
            'max_orders' => 2,
            'rating' => $rating['avg'] ?? null,
            'review_count' => $rating['total'] ?? 0,
        ];
    }
}
