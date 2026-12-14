<?php

namespace Database\Factories;

use App\Enums\HandoverMethod;
use App\Enums\OrderStatus;
use App\Models\DeviceCategory;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceOrder> */
class ServiceOrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_code' => 'ORD-'.now()->format('Ymd').'-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'customer_id' => User::factory()->customer(),
            'device_category_id' => DeviceCategory::factory(),
            'device_brand_model' => 'Samsung Galaxy A54',
            'complaint_description' => 'Layar retak dan sentuhan tidak responsif.',
            'handover_method' => HandoverMethod::PickupDelivery,
            'pickup_address' => 'Jl. Braga No. 1, Bandung',
            'pickup_lat' => -6.9175,
            'pickup_lng' => 107.6191,
            'delivery_fee' => 0,
            'status' => OrderStatus::Diajukan,
        ];
    }
}
