<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    public function test_calculate_fee_is_public_and_follows_k3(): void
    {
        $this->getJson('/api/v1/calculate-fee?distance_km=4.2&method=pickup_delivery')
            ->assertOk()->assertJson(['delivery_fee' => 13000, 'platform_service_fee' => 5000]);
        $this->getJson('/api/v1/calculate-fee?distance_km=1.2&method=pickup_delivery')->assertOk()->assertJson(['delivery_fee' => 8000]);
        $this->getJson('/api/v1/calculate-fee?distance_km=9&method=drop_off')->assertOk()->assertJson(['delivery_fee' => 0]);
        $this->getJson('/api/v1/calculate-fee?distance_km=99&method=drop_off')->assertStatus(422);
    }

    public function test_nearby_requires_authentication(): void
    {
        $this->getJson('/api/v1/technicians/nearby?lat=-6.9&lng=107.6')->assertStatus(401);
    }

    public function test_nearby_filters_by_radius_online_slots_and_verification_sorted_by_distance(): void
    {
        $this->seedRoles();
        $customer = User::factory()->customer()->create();

        $near = User::factory()->teknisi(-6.9200, 107.6100)->create(['name' => 'Dekat']);
        $mid = User::factory()->teknisi(-6.9800, 107.6100)->create(['name' => 'Menengah']);          // ~6.7 km
        User::factory()->teknisi(-7.2500, 107.6100)->create(['name' => 'Jauh']);                      // ~37 km
        User::factory()->teknisi(-6.9150, 107.6100, online: false)->create(['name' => 'Offline']);
        User::factory()->teknisi(-6.9150, 107.6100, active: 2)->create(['name' => 'Penuh']);
        User::factory()->teknisi(-6.9150, 107.6100, profile: ['verification_status' => 'pending'])->create(['name' => 'Pending']);

        $res = $this->actingAs($customer)->getJson('/api/v1/technicians/nearby?lat=-6.9147&lng=107.6098&method=pickup_delivery')->assertOk();

        $this->assertSame([$near->id, $mid->id], collect($res->json('data'))->pluck('id')->all());
        $this->assertLessThan($res->json('data.1.distance_km'), $res->json('data.0.distance_km'));
        $this->assertGreaterThanOrEqual(8000, $res->json('data.0.delivery_fee'));
        $this->assertSame(2, $res->json('meta.count'));
    }

    public function test_dropoff_method_gives_zero_delivery_fee_in_radar(): void
    {
        $this->seedRoles();
        $customer = User::factory()->customer()->create();
        User::factory()->teknisi(-6.9200, 107.6100)->create();

        $this->actingAs($customer)->getJson('/api/v1/technicians/nearby?lat=-6.9147&lng=107.6098&method=drop_off')
            ->assertOk()->assertJsonPath('data.0.delivery_fee', 0);
    }

    public function test_teknisi_role_cannot_use_radar_endpoint(): void
    {
        $this->seedRoles();
        $tech = User::factory()->teknisi()->create();
        $this->actingAs($tech)->getJson('/api/v1/technicians/nearby?lat=-6.9&lng=107.6')->assertStatus(403);
    }
}
