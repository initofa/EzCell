<?php

namespace Database\Factories;

use App\Models\DeviceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DeviceCategory> */
class DeviceCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'device_type' => fake()->randomElement(['HP', 'Laptop']),
            'damage_name' => fake()->randomElement(['Ganti LCD', 'Ganti Baterai', 'Port Charging', 'Mati Total']),
            'description' => fake()->sentence(),
            'estimated_base_price' => fake()->numberBetween(2, 15) * 100000,
            'is_active' => true,
        ];
    }
}
