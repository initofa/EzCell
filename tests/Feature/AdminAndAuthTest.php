<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Mail\EstimationReadyMail;
use App\Mail\OrderConfirmedMail;
use App\Mail\PaymentSuccessMail;
use App\Mail\StatusChangedMail;
use App\Models\Complaint;
use App\Models\DeviceCategory;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;

class AdminAndAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_admin_pages_render_and_technician_verification_flow(): void
    {
        $admin = User::factory()->admin()->create();
        $tech = User::factory()->teknisi(profile: ['verification_status' => 'pending', 'verified_at' => null])->create(['is_verified' => false, 'is_online' => false]);
        $profile = $tech->technicianProfile()->first();

        $this->actingAs($admin);
        foreach (['/admin', '/admin/teknisi', "/admin/teknisi/{$profile->id}", '/admin/master', '/admin/pesanan', '/admin/keuangan', '/admin/komplain', '/admin/pengguna'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->post("/admin/teknisi/{$profile->id}/tolak", [])->assertSessionHasErrors('verification_note');
        $this->post("/admin/teknisi/{$profile->id}/setujui", ['verification_note' => 'Dokumen lengkap'])->assertRedirect();

        $this->assertSame('approved', $profile->refresh()->verification_status->value);
        $this->assertTrue($tech->refresh()->is_verified);
        $this->assertSame($admin->id, $profile->verified_by);
    }

    public function test_admin_master_crud_and_soft_disable_when_used(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/master', ['device_type' => 'HP', 'damage_name' => 'Kamera Rusak', 'estimated_base_price' => 400000, 'is_active' => 1])->assertSessionHas('status');
        $cat = DeviceCategory::where('damage_name', 'Kamera Rusak')->first();
        $this->assertTrue($cat->is_active);

        $this->put("/admin/master/{$cat->id}", ['device_type' => 'HP', 'damage_name' => 'Kamera Depan Rusak', 'estimated_base_price' => 450000])->assertSessionHas('status');
        $this->assertFalse($cat->refresh()->is_active, 'checkbox tidak dicentang berarti nonaktif');

        ServiceOrder::factory()->create(['device_category_id' => $cat->id]);
        $this->delete("/admin/master/{$cat->id}")->assertSessionHas('status');
        $this->assertNotNull(DeviceCategory::find($cat->id));

        $this->post('/admin/master', ['device_type' => 'Tablet', 'damage_name' => 'x', 'estimated_base_price' => 1])->assertSessionHasErrors('device_type');
    }

    public function test_admin_resolves_complaint_and_kpis_count_settled_payments(): void
    {
        $admin = User::factory()->admin()->create();
        $order = ServiceOrder::factory()->create(['status' => OrderStatus::Bergaransi]);
        $order->payment()->create(['midtrans_order_id' => $order->order_code, 'gross_amount' => 240055, 'platform_fee' => 22555, 'technician_earning' => 217500, 'payment_status' => 'settlement', 'paid_at' => now()]);
        $c = Complaint::create(['service_order_id' => $order->id, 'reporter_id' => $order->customer_id, 'description' => 'Baterai boros banget']);

        $this->actingAs($admin)->get('/admin/keuangan')->assertOk()->assertSee('Rp240.055')->assertSee('Rp22.555');
        $this->put("/admin/komplain/{$c->id}", ['status' => 'resolved'])->assertSessionHasErrors('resolution_note');
        $this->put("/admin/komplain/{$c->id}", ['status' => 'resolved', 'resolution_note' => 'Diganti baterai baru'])->assertSessionHas('status');
        $this->assertSame('resolved', $c->refresh()->status->value);
        $this->assertSame($admin->id, $c->resolved_by);
    }

    public function test_admin_can_anonymize_user_but_not_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $cust = User::factory()->customer()->create();
        $this->actingAs($admin)->delete("/admin/pengguna/{$cust->id}")->assertSessionHas('status');
        $this->assertNotNull(User::withTrashed()->find($cust->id)->anonymized_at);
        $this->delete("/admin/pengguna/{$admin->id}")->assertSessionHas('error');
    }

    public function test_login_logout_and_throttle(): void
    {
        $user = User::factory()->customer()->create(['email' => 'a@example.com']);
        $this->post('/masuk', ['email' => 'a@example.com', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/masuk', ['email' => 'a@example.com', 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post('/keluar')->assertRedirect(route('landing'));
        $this->assertGuest();

        foreach (range(1, 5) as $i) {
            $this->post('/masuk', ['email' => 'a@example.com', 'password' => 'x']);
        }
        $this->post('/masuk', ['email' => 'a@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    private function mockGoogle(array $raw, string $email = 'g@example.com'): void
    {
        $u = (new SocialUser)->map(['id' => 'g-123', 'name' => 'Gina', 'email' => $email, 'avatar' => null]);
        $u->user = $raw;
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->andReturn($u);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_google_new_user_must_give_pdp_consent_before_account_is_created(): void
    {
        $this->mockGoogle(['email_verified' => true]);
        $this->get('/auth/google/callback')->assertRedirect(route('google.consent'));
        $this->assertDatabaseMissing('users', ['email' => 'g@example.com']);

        $this->get('/auth/google/persetujuan')->assertOk();
        $this->post('/auth/google/persetujuan', ['phone' => '081234567890'])->assertSessionHasErrors('pdp_consent');
        $this->post('/auth/google/persetujuan', ['phone' => '081234567890', 'pdp_consent' => '1'])->assertRedirect(route('customer.dashboard'));

        $u = User::where('email', 'g@example.com')->first();
        $this->assertTrue($u->hasRole('customer'));
        $this->assertNotNull($u->pdp_consent_at);
        $this->assertSame('g-123', $u->google_id);
    }

    public function test_google_rejects_unverified_email_and_technician_accounts(): void
    {
        $this->mockGoogle(['email_verified' => false]);
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        User::factory()->teknisi()->create(['email' => 'g@example.com']);
        $this->mockGoogle(['email_verified' => true]);
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_google_links_existing_verified_customer(): void
    {
        $c = User::factory()->customer()->create(['email' => 'g@example.com']);
        $this->mockGoogle(['email_verified' => true]);
        $this->get('/auth/google/callback')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($c);
        $this->assertSame('g-123', $c->refresh()->google_id);
    }

    public function test_all_mailables_render_without_errors(): void
    {
        $tech = User::factory()->teknisi()->create();
        $order = ServiceOrder::factory()->create(['technician_id' => $tech->id, 'status' => OrderStatus::Diproses, 'delivery_fee' => 8000]);
        $order->estimation()->create(['diagnosis_note' => 'x', 'service_fee' => 100000, 'sparepart_fee' => 0, 'platform_service_fee' => 5000, 'total_amount' => 113000, 'approval_status' => 'pending']);
        $order->payment()->create(['midtrans_order_id' => $order->order_code, 'gross_amount' => 113000, 'platform_fee' => 15000, 'technician_earning' => 98000]);
        $order = ServiceOrder::find($order->id);

        foreach ([new OrderConfirmedMail($order), new EstimationReadyMail($order), new PaymentSuccessMail($order), new StatusChangedMail($order, 'Judul', 'Isi pesan')] as $mail) {
            $html = $mail->render();
            $this->assertStringContainsString($order->order_code, $html);
        }
        $this->assertStringContainsString('Rp113.000', (new EstimationReadyMail($order))->render());
    }

    public function test_reverse_geocode_proxy_sends_app_user_agent_and_caches(): void
    {
        config(['ezcell.nominatim_user_agent' => 'EzCellTest/1.0 (test@ezcell.test)']);
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response(['display_name' => 'Jl. Braga, Bandung'])]);

        $u = User::factory()->customer()->create();
        $this->actingAs($u)->getJson('/api/v1/geocode/reverse?lat=-6.9175&lng=107.6191')->assertOk()->assertJson(['address' => 'Jl. Braga, Bandung', 'resolved' => true]);
        $this->getJson('/api/v1/geocode/reverse?lat=-6.9175&lng=107.6191')->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->hasHeader('User-Agent', 'EzCellTest/1.0 (test@ezcell.test)'));
    }

    public function test_geocode_falls_back_to_coordinates_when_nominatim_fails(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response('', 500)]);
        $this->getJson('/api/v1/geocode/reverse?lat=-6.1&lng=107.1')->assertOk()->assertJson(['resolved' => false]);
    }

    public function test_calculate_breakdown_endpoint_for_technicians(): void
    {
        $tech = User::factory()->teknisi()->create();
        $this->actingAs($tech)->getJson('/api/v1/calculate-breakdown?service_fee=175555&sparepart_fee=50000&delivery_fee=9500')
            ->assertOk()->assertJson(['total_amount' => 240055, 'platform_fee' => 22555, 'technician_earning' => 217500]);
    }
}
