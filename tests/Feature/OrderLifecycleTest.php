<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\OrderStatus;
use App\Models\DeviceCategory;
use App\Models\ServiceOrder;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Services\InvalidOrderTransition;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private OrderStatusService $orders;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Mail::fake();
        $this->orders = app(OrderStatusService::class);
    }

    private function booking(User $customer): ServiceOrder
    {
        $cat = DeviceCategory::factory()->create();

        return $this->orders->createOrder($customer, [
            'device_category_id' => $cat->id,
            'device_brand_model' => 'iPhone 13',
            'complaint_description' => 'Layar retak parah',
            'handover_method' => 'pickup_delivery',
            'pickup_address' => 'Jl. Braga',
            'pickup_lat' => -6.9175,
            'pickup_lng' => 107.6191,
        ]);
    }

    public function test_full_happy_path_to_bergaransi_with_single_slot_release(): void
    {
        $customer = User::factory()->customer()->create();
        $tech = User::factory()->teknisi(-6.9200, 107.6200)->create();
        $order = $this->booking($customer);

        $this->assertMatchesRegularExpression('/^ORD-\d{8}-001$/', $order->order_code);

        $this->orders->selectTechnician($order, $tech, $customer);
        $order->refresh();
        $this->assertSame($tech->id, $order->technician_id);
        $this->assertNotNull($order->expires_at);
        $this->assertGreaterThanOrEqual(8000, $order->delivery_fee);
        $this->assertSame(0, $order->delivery_fee % 500);

        $this->orders->acceptOrder($order, $tech);
        $this->assertSame(1, $tech->technicianProfile()->first()->active_orders_count);

        $this->orders->markDeviceReceived($order, $tech);
        $this->orders->submitDiagnosis($order, $tech, ['diagnosis_note' => 'Panel OLED rusak', 'service_fee' => 175555, 'sparepart_fee' => 50000]);
        $order->refresh()->load('estimation');
        $this->assertSame(OrderStatus::Diproses, $order->status);
        $this->assertSame(175555 + 50000 + $order->delivery_fee + 5000, $order->estimation->total_amount);

        // Perbaikan dilarang sebelum approval
        try {
            $this->orders->markRepairDone($order, $tech, 'qc-photos/x.jpg');
            $this->fail('seharusnya ditolak');
        } catch (InvalidOrderTransition) {
            $this->assertTrue(true);
        }

        $this->orders->respondEstimation($order, $customer, true);
        $this->orders->markRepairDone($order, $tech, 'qc-photos/x.jpg');

        $payment = app(PaymentService::class)->initiate($order->refresh());
        $this->assertSame($order->order_code, $payment->midtrans_order_id);
        $this->assertSame($payment->platform_fee + $payment->technician_earning, $payment->gross_amount);
        $this->assertSame(17555 + 5000, $payment->platform_fee); // floor(10% x 175555) + 5000

        [$code] = app(PaymentService::class)->handleNotification($this->midtransPayload($payment->midtrans_order_id, $payment->gross_amount));
        $this->assertSame(200, $code);

        // Belum dikembalikan -> belum SELESAI, slot masih terkunci
        $this->assertSame(OrderStatus::Diproses, $order->refresh()->status);
        $this->assertSame(1, $tech->technicianProfile()->first()->active_orders_count);

        $this->orders->confirmDeviceReturned($order, $tech);
        $order->refresh();
        $this->assertSame(OrderStatus::Bergaransi, $order->status);
        $this->assertNotNull($order->slot_released_at);
        $this->assertSame(0, $tech->technicianProfile()->first()->active_orders_count);
        $this->assertNotNull($order->warranty()->first());

        // Idempoten: tryComplete / release ulang tidak men-decrement lagi
        $this->orders->tryComplete($order->id);
        $this->assertSame(0, $tech->technicianProfile()->first()->active_orders_count);
    }

    public function test_k6_reject_estimation_cancels_and_releases_slot_only_after_device_returned(): void
    {
        $customer = User::factory()->customer()->create();
        $tech = User::factory()->teknisi()->create();
        $order = $this->booking($customer);

        $this->orders->selectTechnician($order, $tech, $customer);
        $this->orders->acceptOrder($order, $tech);
        $this->orders->markDeviceReceived($order, $tech);
        $this->orders->submitDiagnosis($order, $tech, ['diagnosis_note' => 'Motherboard rusak', 'service_fee' => 500000, 'sparepart_fee' => 0]);
        $this->orders->respondEstimation($order, $customer, false);

        $order->refresh()->load('estimation');
        $this->assertSame(OrderStatus::Dibatalkan, $order->status);
        $this->assertSame(ApprovalStatus::Rejected, $order->estimation->approval_status);
        $this->assertSame(1, $tech->technicianProfile()->first()->active_orders_count, 'slot belum dilepas');

        $this->orders->confirmDeviceReturned($order, $tech);
        $this->assertSame(0, $tech->technicianProfile()->first()->active_orders_count);
        $this->assertNotNull($order->refresh()->slot_released_at);
    }

    public function test_capacity_never_exceeds_two_active_orders(): void
    {
        $tech = User::factory()->teknisi()->create();
        $orders = [];
        foreach (range(1, 3) as $i) {
            $c = User::factory()->customer()->create();
            $o = $this->booking($c);
            $this->orders->selectTechnician($o, $tech, $c);
            $orders[] = [$o, $c];
        }

        $this->orders->acceptOrder($orders[0][0], $tech);
        // Setelah slot ke-2 penuh, teknisi hilang dari radar; pemilihan ke-3 sudah terlanjur terjadi sebelum penuh
        $this->orders->acceptOrder($orders[1][0], $tech);

        $this->expectException(InvalidOrderTransition::class);
        $this->orders->acceptOrder($orders[2][0], $tech);
    }

    public function test_k5_lazy_expiration_returns_order_to_radar(): void
    {
        $customer = User::factory()->customer()->create();
        $tech = User::factory()->teknisi()->create();
        $order = $this->booking($customer);
        $this->orders->selectTechnician($order, $tech, $customer);

        $this->travel(11)->minutes();

        $this->assertSame(1, $this->orders->expireStale(customerId: $customer->id));
        $order->refresh();
        $this->assertNull($order->technician_id);
        $this->assertNull($order->expires_at);
        $this->assertTrue($order->isAwaitingTechnician());

        // Teknisi tidak bisa menerima order yang sudah kedaluwarsa
        $this->expectException(InvalidOrderTransition::class);
        $this->orders->acceptOrder($order, $tech);
    }

    public function test_customer_cancel_before_pickup_releases_slot_immediately(): void
    {
        $customer = User::factory()->customer()->create();
        $tech = User::factory()->teknisi()->create();
        $order = $this->booking($customer);
        $this->orders->selectTechnician($order, $tech, $customer);
        $this->orders->acceptOrder($order, $tech);

        $this->orders->cancelByCustomer($order, $customer, 'Berubah pikiran');

        $this->assertSame(OrderStatus::Dibatalkan, $order->refresh()->status);
        $this->assertSame(0, $tech->technicianProfile()->first()->active_orders_count);
    }

    public function test_teknisi_cannot_act_on_someone_elses_order(): void
    {
        $customer = User::factory()->customer()->create();
        $tech = User::factory()->teknisi()->create();
        $other = User::factory()->teknisi()->create();
        $order = $this->booking($customer);
        $this->orders->selectTechnician($order, $tech, $customer);

        $this->expectException(InvalidOrderTransition::class);
        $this->orders->acceptOrder($order, $other);
    }

    public function test_status_log_records_every_transition(): void
    {
        $customer = User::factory()->customer()->create();
        $tech = User::factory()->teknisi()->create();
        $order = $this->booking($customer);
        $this->orders->selectTechnician($order, $tech, $customer);
        $this->orders->acceptOrder($order, $tech);

        $logs = $order->statusLogs()->get();
        $this->assertTrue($logs->contains(fn ($l) => $l->to_status === OrderStatus::Dikonfirmasi && $l->from_status === OrderStatus::Diajukan && $l->actor_id === $tech->id));
    }
}
