<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\DeviceCategory;
use App\Models\ServiceOrder;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Services\OrderStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Mail::fake();
        Storage::fake('local');
    }

    public function test_customer_registration_records_pdp_consent_and_requires_it(): void
    {
        $payload = ['name' => 'Budi', 'email' => 'budi@example.com', 'phone' => '081234567890', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'];

        $this->post('/daftar', $payload)->assertSessionHasErrors('pdp_consent');
        $this->assertDatabaseMissing('users', ['email' => 'budi@example.com']);

        $this->post('/daftar', $payload + ['pdp_consent' => '1'])->assertRedirect(route('customer.dashboard'));
        $user = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($user->pdp_consent_at);
        $this->assertTrue($user->hasRole('customer'));
    }

    public function test_role_field_cannot_be_injected_into_registration(): void
    {
        $this->post('/daftar', [
            'name' => 'Evil', 'email' => 'evil@example.com', 'phone' => '081234567890',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', 'pdp_consent' => '1', 'role' => 'admin',
        ]);
        $this->assertFalse(User::where('email', 'evil@example.com')->first()->hasRole('admin'));
    }

    public function test_technician_registration_stores_private_documents_and_pending_profile(): void
    {
        $doc = fn () => $this->fakePng('d.png');
        $this->post('/daftar-mitra', [
            'name' => 'Raka', 'email' => 'raka@example.com', 'phone' => '081234567890', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
            'workshop_name' => 'Raka Repair', 'workshop_address' => 'Jl. Dago 1', 'latitude' => -6.89, 'longitude' => 107.61,
            'doc_ktp' => $doc(), 'doc_sertifikat' => $doc(), 'doc_foto_workshop' => $doc(), 'pdp_consent' => '1',
        ])->assertRedirect(route('teknisi.dashboard'));

        $user = User::where('email', 'raka@example.com')->first();
        $this->assertTrue($user->hasRole('teknisi'));
        $this->assertFalse($user->is_verified);
        $profile = TechnicianProfile::where('user_id', $user->id)->first();
        $this->assertSame('pending', $profile->verification_status->value);
        $this->assertSame(3, $profile->documents()->count());
        foreach ($profile->documents as $d) {
            Storage::disk('local')->assertExists($d->file_path);
        }
        $this->get('/teknisi')->assertOk()->assertSee('Menunggu verifikasi');
    }

    public function test_unverified_technician_cannot_go_online(): void
    {
        $tech = User::factory()->teknisi(profile: ['verification_status' => 'pending'])->create(['is_online' => false]);
        $this->actingAs($tech)->post('/teknisi/online')->assertSessionHas('error');
        $this->assertFalse($tech->fresh()->is_online);
    }

    public function test_full_web_journey_customer_and_technician(): void
    {
        $customer = User::factory()->customer()->create();
        $tech = User::factory()->teknisi(-6.9200, 107.6200)->create();
        $cat = DeviceCategory::factory()->create();

        // Booking
        $this->actingAs($customer)->get('/customer/pesanan/baru')->assertOk();
        $res = $this->post('/customer/pesanan', [
            'device_category_id' => $cat->id, 'device_brand_model' => 'Redmi Note 12', 'complaint_description' => 'Layar retak dan blank',
            'handover_method' => 'pickup_delivery', 'pickup_address' => 'Jl. Braga 5', 'pickup_lat' => -6.9175, 'pickup_lng' => 107.6191,
            'problem_photo' => $this->fakePng('rusak.png'),
        ]);
        $order = ServiceOrder::first();
        $res->assertRedirect(route('customer.orders.radar', $order));
        Storage::disk('local')->assertExists($order->problem_photo);

        $this->get(route('customer.orders.radar', $order))->assertOk()->assertSee('Radar Teknisi');
        $this->post(route('customer.orders.select-technician', $order), ['technician_id' => $tech->id])->assertRedirect(route('customer.orders.show', $order));
        $this->get(route('customer.orders.show', $order))->assertOk()->assertSee('Menunggu respons teknisi');

        // Teknisi
        $this->actingAs($tech)->get('/teknisi')->assertOk()->assertSee('Order Masuk')->assertSee('Redmi Note 12');
        $this->get(route('teknisi.orders.show', $order))->assertOk();
        $this->post(route('teknisi.orders.accept', $order))->assertSessionHas('status');
        $this->post(route('teknisi.orders.receive', $order))->assertSessionHas('status');
        $this->post(route('teknisi.diagnosis.store', $order), ['diagnosis_note' => 'Panel LCD rusak total', 'service_fee' => 250000, 'sparepart_fee' => 900000])->assertSessionHas('status');
        $this->get(route('teknisi.orders.show', $order))->assertOk()->assertSee('Perbarui Estimasi');

        // QC dilarang sebelum approval
        $this->post(route('teknisi.progress.store', $order), ['qc_photo' => $this->fakePng('qc.png')])->assertSessionHas('error');

        // Customer Approval Gate
        $this->actingAs($customer)->get(route('customer.orders.show', $order))->assertOk()->assertSee('Setujui Estimasi')->assertSee('Rp1.163.000');
        $this->post(route('customer.estimation.approve', $order))->assertSessionHas('status');

        // QC + bayar
        $this->actingAs($tech)->post(route('teknisi.progress.store', $order), ['qc_photo' => $this->fakePng('qc.png')])->assertSessionHas('status');
        $order->refresh();
        Storage::disk('local')->assertExists($order->qc_photo);

        $this->actingAs($customer)->get(route('customer.orders.show', $order))->assertOk()->assertSee('Bayar Sekarang');
        $pay = $this->postJson(route('customer.payment.store', $order))->assertOk()->json();
        $this->assertSame('snap-token-'.$order->order_code, $pay['snap_token']);

        // Webhook lunas
        $payment = $order->payment()->first();
        $this->postJson('/api/v1/webhooks/midtrans', $this->midtransPayload($payment->midtrans_order_id, $payment->gross_amount))->assertOk();

        $this->actingAs($tech)->post(route('teknisi.orders.returned', $order))->assertSessionHas('status');
        $this->assertSame(OrderStatus::Bergaransi, $order->refresh()->status);

        // Layar 8
        $this->actingAs($customer)->get(route('receipts.show', $order))->assertOk()->assertSee('Bukti Pembayaran');
        $this->get(route('warranty.show', $order))->assertOk()->assertSee('WRT-');
        $this->post(route('customer.review.store', $order), ['rating' => 5, 'review_text' => 'Mantap'])->assertSessionHas('status');
        $this->post(route('customer.review.store', $order), ['rating' => 1])->assertSessionHas('error'); // tidak bisa dua kali
        $this->post(route('customer.complaints.store', $order), ['description' => 'Baterai cepat habis setelah servis'])->assertSessionHas('status');
        $this->get(route('customer.orders.show', $order))->assertOk()->assertSee('Garansi Digital');
        $this->get('/customer')->assertOk();

        $this->actingAs($tech)->get('/teknisi/pendapatan')->assertOk()->assertSee('Total pendapatan');
    }

    public function test_idor_other_customer_cannot_view_or_act_on_order_or_files(): void
    {
        $owner = User::factory()->customer()->create();
        $intruder = User::factory()->customer()->create();
        $tech = User::factory()->teknisi()->create();
        $otherTech = User::factory()->teknisi()->create();

        Storage::disk('local')->put('problem-photos/x.jpg', 'img');
        $order = ServiceOrder::factory()->create([
            'customer_id' => $owner->id, 'technician_id' => $tech->id, 'status' => OrderStatus::Dikonfirmasi,
            'problem_photo' => 'problem-photos/x.jpg', 'accepted_at' => now(),
        ]);

        $this->actingAs($intruder)->get(route('customer.orders.show', $order))->assertForbidden();
        $this->get(route('files.order', [$order, 'problem']))->assertForbidden();
        $this->post(route('customer.orders.cancel', $order))->assertForbidden();
        $this->postJson(route('customer.payment.store', $order))->assertForbidden();
        $this->getJson("/api/v1/orders/{$order->order_code}/status")->assertForbidden();

        $this->actingAs($otherTech)->get(route('teknisi.orders.show', $order))->assertForbidden();
        $this->post(route('teknisi.orders.receive', $order))->assertForbidden();
        $this->get(route('files.order', [$order, 'problem']))->assertForbidden();

        $this->actingAs($owner)->get(route('files.order', [$order, 'problem']))->assertOk();
        $this->actingAs($tech)->get(route('files.order', [$order, 'problem']))->assertOk();
        $this->actingAs($owner)->getJson("/api/v1/orders/{$order->order_code}/status")->assertOk()->assertJsonPath('data.status', 'DIKONFIRMASI');
    }

    public function test_role_middleware_blocks_cross_role_access(): void
    {
        $customer = User::factory()->customer()->create();
        $tech = User::factory()->teknisi()->create();
        $this->actingAs($customer)->get('/teknisi')->assertForbidden();
        $this->get('/admin')->assertForbidden();
        $this->actingAs($tech)->get('/customer')->assertForbidden();
        $this->get('/admin/keuangan')->assertForbidden();
    }

    public function test_customer_cannot_approve_estimation_of_another_customer(): void
    {
        $owner = User::factory()->customer()->create();
        $intruder = User::factory()->customer()->create();
        $tech = User::factory()->teknisi()->create();
        $order = ServiceOrder::factory()->create(['customer_id' => $owner->id, 'technician_id' => $tech->id, 'status' => OrderStatus::Diproses]);
        $order->estimation()->create(['diagnosis_note' => 'x', 'service_fee' => 1, 'sparepart_fee' => 0, 'platform_service_fee' => 5000, 'total_amount' => 5001, 'approval_status' => 'pending']);

        $this->actingAs($intruder)->post(route('customer.estimation.approve', $order))->assertForbidden();
        $this->assertSame('pending', $order->estimation()->first()->approval_status->value);
    }

    public function test_upload_validation_rejects_non_images_and_oversize(): void
    {
        $customer = User::factory()->customer()->create();
        $cat = DeviceCategory::factory()->create();
        $base = ['device_category_id' => $cat->id, 'device_brand_model' => 'X', 'complaint_description' => 'Layar retak parah', 'handover_method' => 'drop_off', 'pickup_address' => 'a', 'pickup_lat' => -6.9, 'pickup_lng' => 107.6];

        $this->actingAs($customer)->post('/customer/pesanan', $base + ['problem_photo' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php')])->assertSessionHasErrors('problem_photo');
        $this->post('/customer/pesanan', $base + ['problem_photo' => $this->fakePng('big.png', 6000)])->assertSessionHasErrors('problem_photo');
        $this->post('/customer/pesanan', array_merge($base, ['handover_method' => 'teleport']))->assertSessionHasErrors('handover_method');
        $this->assertSame(0, ServiceOrder::count());
    }

    public function test_pdp_account_anonymization_keeps_financial_records(): void
    {
        $customer = User::factory()->customer()->create(['email' => 'hapus@example.com', 'name' => 'Dewi']);
        $order = ServiceOrder::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Bergaransi]);

        $this->actingAs($customer)->delete('/customer/profil', ['password' => 'salah'])->assertSessionHasErrors(null, 'deleteAccount');
        $this->delete('/customer/profil', ['password' => 'password'])->assertRedirect(route('landing'));

        $fresh = User::withTrashed()->find($customer->id);
        $this->assertNotNull($fresh->anonymized_at);
        $this->assertTrue($fresh->trashed());
        $this->assertStringNotContainsString('hapus@example.com', $fresh->email);
        $this->assertStringStartsWith('Pengguna Terhapus', $fresh->name);
        $this->assertNull($fresh->phone);
        $this->assertNotNull(ServiceOrder::find($order->id), 'riwayat order tetap ada');
        $this->assertGuest();
    }

    public function test_account_deletion_blocked_while_orders_are_open(): void
    {
        $customer = User::factory()->customer()->create();
        ServiceOrder::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Diajukan]);

        $this->actingAs($customer)->delete('/customer/profil', ['password' => 'password'])->assertSessionHas('error');
        $this->assertNull($customer->fresh()->anonymized_at);
    }

    public function test_k5_order_page_triggers_lazy_expiration(): void
    {
        $customer = User::factory()->customer()->create();
        $tech = User::factory()->teknisi()->create();
        $order = ServiceOrder::factory()->create([
            'customer_id' => $customer->id, 'technician_id' => $tech->id, 'status' => OrderStatus::Diajukan, 'expires_at' => now()->subMinute(),
        ]);

        $this->actingAs($customer)->get(route('customer.orders.show', $order))->assertOk()->assertSee('Pilih teknisi');
        $this->assertNull($order->fresh()->technician_id);
    }
}
