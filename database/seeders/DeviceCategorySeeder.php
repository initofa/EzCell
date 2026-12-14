<?php

namespace Database\Seeders;

use App\Models\DeviceCategory;
use Illuminate\Database\Seeder;

class DeviceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['HP', 'Ganti LCD atau Layar Retak', 1250000],
            ['HP', 'Ganti Baterai dan Kalibrasi', 320000],
            ['HP', 'Perbaikan Port Charging atau IC Charger', 280000],
            ['HP', 'Mati Total atau Korsleting Motherboard', 650000],
            ['Laptop', 'Ganti Panel LCD atau IPS Laptop', 1450000],
            ['Laptop', 'Upgrade SSD atau RAM dan Instalasi OS', 450000],
            ['Laptop', 'Ganti Keyboard dan Cleaning Thermal Paste', 380000],
            ['Laptop', 'Perbaikan Engsel atau Kipas Overheat', 350000],
        ];

        foreach ($rows as [$type, $name, $price]) {
            DeviceCategory::query()->updateOrCreate(
                ['device_type' => $type, 'damage_name' => $name],
                ['estimated_base_price' => $price, 'is_active' => true],
            );
        }
    }
}
