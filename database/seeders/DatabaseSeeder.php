<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolePermissionSeeder::class, DeviceCategorySeeder::class]);

        // Admin hanya dibuat dari seeder (PRD 4.2)
        $admin = User::query()->updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@ezcell.test')],
            [
                'name' => 'Admin EzCell',
                'password' => env('ADMIN_PASSWORD', 'admin123'),
                'is_verified' => true,
                'pdp_consent_at' => now(),
                'email_verified_at' => now(),
            ],
        );
        $admin->syncRoles(Role::Admin->value);

        if (app()->environment('production')) {
            return; // data demo tidak untuk produksi
        }

        // Customer demo
        $customer = User::query()->updateOrCreate(['email' => 'customer@ezcell.test'], [
            'name' => 'Nadia Kusuma', 'password' => 'password', 'phone' => '081234567890',
            'pdp_consent_at' => now(), 'email_verified_at' => now(),
        ]);
        $customer->syncRoles(Role::Customer->value);

        // Teknisi demo di sekitar Bandung (koordinat dari mockup)
        $techs = [
            ['teknisi1@ezcell.test', 'Raka Pratama', 'Sinar Tech Repair Lab', -6.8891, 107.6168, true, VerificationStatus::Approved],
            ['teknisi2@ezcell.test', 'Dimas Nugraha', 'Dago Microsoldering Studio', -6.8742, 107.6211, true, VerificationStatus::Approved],
            ['teknisi3@ezcell.test', 'Fajar Hidayat', 'Cihampelas Device Care', -6.9045, 107.6032, true, VerificationStatus::Approved],
            ['teknisi4@ezcell.test', 'Hendri Wijaya', 'Antapani Gadget Clinic', -6.9120, 107.6600, false, VerificationStatus::Pending],
        ];

        foreach ($techs as [$email, $name, $workshop, $lat, $lng, $online, $status]) {
            $approved = $status === VerificationStatus::Approved;
            $user = User::query()->updateOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'password', 'phone' => '0822'.random_int(10000000, 99999999),
                'address' => $workshop.', Bandung', 'latitude' => $lat, 'longitude' => $lng,
                'is_verified' => $approved, 'is_online' => $online && $approved,
                'pdp_consent_at' => now(), 'email_verified_at' => now(),
            ]);
            $user->syncRoles(Role::Teknisi->value);

            TechnicianProfile::query()->updateOrCreate(['user_id' => $user->id], [
                'workshop_name' => $workshop,
                'workshop_address' => $workshop.', Bandung',
                'verification_status' => $status,
                'verified_at' => $approved ? now() : null,
                'verified_by' => $approved ? $admin->id : null,
            ]);
        }
    }
}
