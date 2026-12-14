<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => '08'.fake()->numerify('##########'),
            'pdp_consent_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function customer(): static
    {
        return $this->afterCreating(fn (User $u) => $u->assignRole(Role::Customer->value));
    }

    public function admin(): static
    {
        return $this->afterCreating(fn (User $u) => $u->assignRole(Role::Admin->value));
    }

    /**
     * Teknisi terverifikasi di koordinat tertentu (default pusat Bandung).
     *
     * @param  array<string, mixed>  $profile
     */
    public function teknisi(float $lat = -6.9147, float $lng = 107.6098, bool $online = true, int $active = 0, array $profile = []): static
    {
        return $this
            ->state(fn () => ['latitude' => $lat, 'longitude' => $lng, 'is_verified' => true, 'is_online' => $online])
            ->afterCreating(function (User $u) use ($active, $profile) {
                $u->assignRole(Role::Teknisi->value);
                TechnicianProfile::query()->create($profile + [
                    'user_id' => $u->id,
                    'workshop_name' => 'Workshop '.fake()->lastName(),
                    'workshop_address' => fake()->streetAddress().', Bandung',
                    'verification_status' => VerificationStatus::Approved,
                    'verified_at' => now(),
                    'active_orders_count' => $active,
                ]);
            });
    }
}
