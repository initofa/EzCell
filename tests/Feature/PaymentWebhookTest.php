<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\FakeSnapGateway;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function readyOrder(): ServiceOrder
    {
        $this->seedRoles();
        Mail::fake();
        $tech = User::factory()->teknisi()->create();
        $order = ServiceOrder::factory()->create([
            'technician_id' => $tech->id,
            'status' => OrderStatus::Diproses,
            'qc_photo' => 'qc-photos/a.jpg',
            'delivery_fee' => 8000,
            'accepted_at' => now(),
        ]);
        $order->estimation()->create([
            'diagnosis_note' => 'x', 'service_fee' => 200000, 'sparepart_fee' => 100000,
            'platform_service_fee' => 5000, 'total_amount' => 313000, 'approval_status' => 'approved',
        ]);

        return $order->refresh();
    }

    public function test_payment_not_available_before_approval_and_qc(): void
    {
        $this->seedRoles();
        $order = ServiceOrder::factory()->create(['status' => OrderStatus::Diproses]);

        $this->expectException(\App\Services\InvalidOrderTransition::class);
        app(PaymentService::class)->initiate($order);
    }

    public function test_invalid_signature_is_rejected_and_payment_stays_pending(): void
    {
        $order = $this->readyOrder();
        $payment = app(PaymentService::class)->initiate($order);

        $payload = $this->midtransPayload($payment->midtrans_order_id, $payment->gross_amount);
        $payload['signature_key'] = str_repeat('0', 128);

        $this->postJson('/api/v1/webhooks/midtrans', $payload)->assertStatus(403);
        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->payment_status);
    }

    public function test_amount_mismatch_is_rejected(): void
    {
        $order = $this->readyOrder();
        $payment = app(PaymentService::class)->initiate($order);

        $this->postJson('/api/v1/webhooks/midtrans', $this->midtransPayload($payment->midtrans_order_id, $payment->gross_amount - 1000))
            ->assertStatus(400);
        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->payment_status);
    }

    public function test_valid_settlement_is_idempotent_and_sets_paid(): void
    {
        $order = $this->readyOrder();
        $payment = app(PaymentService::class)->initiate($order);
        $payload = $this->midtransPayload($payment->midtrans_order_id, $payment->gross_amount);

        $this->postJson('/api/v1/webhooks/midtrans', $payload)->assertOk();
        $this->postJson('/api/v1/webhooks/midtrans', $payload)->assertOk()->assertJson(['message' => 'already settled']);

        $payment->refresh();
        $this->assertSame(PaymentStatus::Settlement, $payment->payment_status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame(1, $order->statusLogs()->where('note', 'like', 'Pembayaran lunas%')->count());
    }

    public function test_settlement_cannot_be_downgraded_by_later_expire(): void
    {
        $order = $this->readyOrder();
        $payment = app(PaymentService::class)->initiate($order);
        $this->postJson('/api/v1/webhooks/midtrans', $this->midtransPayload($payment->midtrans_order_id, $payment->gross_amount))->assertOk();
        $this->postJson('/api/v1/webhooks/midtrans', $this->midtransPayload($payment->midtrans_order_id, $payment->gross_amount, 'expire'))->assertOk();

        $this->assertSame(PaymentStatus::Settlement, $payment->refresh()->payment_status);
    }

    public function test_k7_retry_after_expire_uses_suffix_and_new_token(): void
    {
        $order = $this->readyOrder();
        $svc = app(PaymentService::class);
        $p1 = $svc->initiate($order);
        $this->assertSame($order->order_code, $p1->midtrans_order_id);

        // token pending dipakai ulang
        $this->assertSame($p1->snap_token, $svc->initiate($order->refresh())->snap_token);

        $this->postJson('/api/v1/webhooks/midtrans', $this->midtransPayload($p1->midtrans_order_id, $p1->gross_amount, 'expire'))->assertOk();
        $p2 = $svc->initiate($order->refresh());
        $this->assertSame($order->order_code.'-R2', $p2->midtrans_order_id);
        $this->assertSame($p1->id, $p2->id, 'tetap hasOne');
        $this->assertSame(PaymentStatus::Pending, $p2->payment_status);

        $this->postJson('/api/v1/webhooks/midtrans', $this->midtransPayload($p2->midtrans_order_id, $p2->gross_amount, 'expire'))->assertOk();
        $this->assertSame($order->order_code.'-R3', $svc->initiate($order->refresh())->midtrans_order_id);

        // webhook untuk percobaan lama (-R2) tetap dikenali
        $p3 = $order->payment()->first();
        $this->postJson('/api/v1/webhooks/midtrans', $this->midtransPayload($order->order_code.'-R2', $p3->gross_amount))->assertOk();
        $this->assertSame(PaymentStatus::Settlement, $p3->refresh()->payment_status);
    }

    public function test_snap_params_sum_equals_gross_amount(): void
    {
        $order = $this->readyOrder();
        app(PaymentService::class)->initiate($order);

        $params = FakeSnapGateway::$created[0];
        $sum = collect($params['item_details'])->sum(fn ($i) => $i['price'] * $i['quantity']);
        $this->assertSame($params['transaction_details']['gross_amount'], $sum);
        $this->assertSame(313000, $sum);
    }

    public function test_sync_from_gateway_applies_status(): void
    {
        $order = $this->readyOrder();
        $svc = app(PaymentService::class);
        $payment = $svc->initiate($order);

        FakeSnapGateway::$statusResponses[$payment->midtrans_order_id] = [
            'order_id' => $payment->midtrans_order_id,
            'transaction_status' => 'settlement',
            'gross_amount' => number_format($payment->gross_amount, 2, '.', ''),
            'payment_type' => 'qris',
        ];

        [$code] = $svc->syncFromGateway($payment);
        $this->assertSame(200, $code);
        $this->assertSame(PaymentStatus::Settlement, $payment->refresh()->payment_status);
    }
}
