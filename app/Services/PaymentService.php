<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\ServiceOrder;
use App\Services\Midtrans\SnapGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Midtrans Snap (Modul 6): token dibuat di server, status lunas HANYA dari webhook
 * ber-signature SHA-512 yang valid dan idempoten (R5).
 */
final class PaymentService
{
    public function __construct(
        private readonly SnapGateway $gateway,
        private readonly FeeCalculatorService $fees,
        private readonly OrderStatusService $orders,
    ) {
    }

    /**
     * Buat/ambil Snap token untuk order yang siap dibayar.
     * K7: relasi tetap hasOne; percobaan ulang memberi suffix -R2, -R3, ... pada midtrans_order_id.
     */
    public function initiate(ServiceOrder $order): Payment
    {
        $order->loadMissing(['estimation', 'customer', 'payment']);

        if (! $order->isReadyForPayment()) {
            throw new InvalidOrderTransition('Pembayaran dibuka setelah estimasi disetujui dan foto QC diunggah.');
        }

        return DB::transaction(function () use ($order): Payment {
            $payment = Payment::query()->where('service_order_id', $order->id)->lockForUpdate()->first();

            if ($payment?->isSettled()) {
                throw new InvalidOrderTransition('Pesanan ini sudah dibayar.');
            }

            // Token pending yang masih ada dipakai ulang (customer menutup popup lalu klik lagi).
            if ($payment !== null && $payment->payment_status === PaymentStatus::Pending && $payment->snap_token) {
                return $payment;
            }

            $estimation = $order->estimation;
            $breakdown = $this->fees->calculateOrderBreakdown(
                $estimation->service_fee,
                $estimation->sparepart_fee,
                (int) $order->delivery_fee,
            );

            $midtransOrderId = $payment === null
                ? $order->order_code
                : $this->nextAttemptId($payment->midtrans_order_id, $order->order_code);

            $token = $this->gateway->createSnapToken($this->snapParams($order, $midtransOrderId, $breakdown));

            $attributes = [
                'midtrans_order_id' => $midtransOrderId,
                'snap_token' => $token,
                'gross_amount' => $breakdown['total_amount'],
                'platform_fee' => $breakdown['platform_fee'],
                'technician_earning' => $breakdown['technician_earning'],
                'payment_status' => PaymentStatus::Pending,
            ];

            if ($payment === null) {
                return Payment::query()->create(['service_order_id' => $order->id] + $attributes);
            }

            $payment->forceFill($attributes)->save();

            return $payment;
        });
    }

    /**
     * Proses notifikasi Midtrans. Return [kode HTTP, pesan].
     *
     * @param array<string, mixed> $payload
     * @return array{0:int, 1:string}
     */
    public function handleNotification(array $payload): array
    {
        if (! $this->isSignatureValid($payload)) {
            Log::warning('Webhook Midtrans: signature tidak valid', ['order_id' => $payload['order_id'] ?? null]);

            return [403, 'invalid signature'];
        }

        return $this->applyStatus($payload);
    }

    /**
     * Sinkron manual ke Midtrans (server-to-server) untuk lingkungan tanpa tunnel (R6).
     * Respons berasal langsung dari Midtrans dengan Server Key, jadi aman dipercaya.
     */
    public function syncFromGateway(Payment $payment): array
    {
        $status = $this->gateway->transactionStatus($payment->midtrans_order_id);
        if (! isset($status['transaction_status'], $status['order_id'])) {
            return [404, 'transaksi belum ada di Midtrans'];
        }

        return $this->applyStatus($status);
    }

    /** @param array<string, mixed> $payload */
    public function isSignatureValid(array $payload): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $key) {
            if (! isset($payload[$key]) || ! is_scalar($payload[$key])) {
                return false;
            }
        }

        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('services.midtrans.server_key'));

        return hash_equals($expected, (string) $payload['signature_key']);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{0:int, 1:string}
     */
    private function applyStatus(array $payload): array
    {
        $midtransOrderId = (string) ($payload['order_id'] ?? '');
        // Webhook percobaan lama (-R1/-R2) tetap dikenali lewat kode order dasar.
        $orderCode = preg_replace('/-R\d+$/', '', $midtransOrderId);

        $newStatus = $this->mapStatus(
            (string) ($payload['transaction_status'] ?? ''),
            (string) ($payload['fraud_status'] ?? 'accept'),
        );

        $settledOrder = null;

        $result = DB::transaction(function () use ($payload, $orderCode, $newStatus, &$settledOrder): array {
            $order = ServiceOrder::query()->where('order_code', $orderCode)->first();
            $payment = $order === null ? null : Payment::query()->where('service_order_id', $order->id)->lockForUpdate()->first();

            if ($order === null || $payment === null) {
                return [404, 'payment not found'];
            }

            // Cocokkan nominal dengan database
            if ((int) round((float) ($payload['gross_amount'] ?? 0)) !== $payment->gross_amount) {
                Log::warning('Webhook Midtrans: nominal tidak cocok', ['order_id' => $payload['order_id'] ?? null]);

                return [400, 'amount mismatch'];
            }

            // Idempoten: settlement tidak boleh diturunkan / diproses dua kali
            if ($payment->isSettled()) {
                return [200, 'already settled'];
            }

            if ($newStatus === null) {
                return [200, 'ignored'];
            }

            $attributes = [
                'payment_status' => $newStatus,
                'payment_type' => $payload['payment_type'] ?? $payment->payment_type,
                'raw_payload' => $payload,
            ];
            if ($newStatus === PaymentStatus::Settlement) {
                $attributes['paid_at'] = now();
            }
            $payment->forceFill($attributes)->save();

            if ($newStatus === PaymentStatus::Settlement) {
                $settledOrder = $order;
            }

            return [200, 'ok'];
        });

        if ($settledOrder !== null) {
            $this->orders->onPaymentSettled($settledOrder);
        }

        return $result;
    }

    private function mapStatus(string $transactionStatus, string $fraudStatus): ?PaymentStatus
    {
        return match ($transactionStatus) {
            'settlement' => PaymentStatus::Settlement,
            'capture' => $fraudStatus === 'accept' ? PaymentStatus::Settlement : PaymentStatus::Pending,
            'pending' => PaymentStatus::Pending,
            'deny' => PaymentStatus::Deny,
            'cancel' => PaymentStatus::Cancel,
            'expire' => PaymentStatus::Expire,
            default => null,
        };
    }

    private function nextAttemptId(string $current, string $orderCode): string
    {
        if (preg_match('/-R(\d+)$/', $current, $m) === 1) {
            return $orderCode.'-R'.((int) $m[1] + 1);
        }

        return $orderCode.'-R2';
    }

    /**
     * @param array{service_fee:int, sparepart_fee:int, delivery_fee:int, platform_service_fee:int, total_amount:int} $b
     * @return array<string, mixed>
     */
    private function snapParams(ServiceOrder $order, string $midtransOrderId, array $b): array
    {
        $items = array_values(array_filter([
            ['id' => 'jasa', 'price' => $b['service_fee'], 'quantity' => 1, 'name' => 'Biaya jasa servis'],
            ['id' => 'sparepart', 'price' => $b['sparepart_fee'], 'quantity' => 1, 'name' => 'Suku cadang'],
            ['id' => 'ongkir', 'price' => $b['delivery_fee'], 'quantity' => 1, 'name' => 'Ongkos kirim'],
            ['id' => 'layanan', 'price' => $b['platform_service_fee'], 'quantity' => 1, 'name' => 'Biaya layanan'],
        ], fn (array $i) => $i['price'] > 0));

        return [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => $b['total_amount'],
            ],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => $order->customer->name,
                'email' => $order->customer->email,
                'phone' => $order->customer->phone,
            ],
        ];
    }
}
