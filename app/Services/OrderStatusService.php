<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\HandoverMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\EstimationReadyMail;
use App\Mail\OrderConfirmedMail;
use App\Mail\PaymentSuccessMail;
use App\Mail\StatusChangedMail;
use App\Models\OrderEstimation;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * State machine pesanan (PRD 6.1): seluruh transisi status, audit log, dan email lewat sini.
 */
final class OrderStatusService
{
    public function __construct(
        private readonly TechnicianCapacityService $capacity,
        private readonly TechnicianMatchingService $matching,
        private readonly FeeCalculatorService $fees,
        private readonly WarrantyService $warranty,
        private readonly Notifier $notifier,
    ) {
    }

    // ------------------------------------------------------------------
    // Pembuatan order & pemilihan teknisi
    // ------------------------------------------------------------------

    /**
     * @param array{device_category_id:int, device_brand_model:string, complaint_description:string,
     *   handover_method:string, pickup_address:string, pickup_lat:float, pickup_lng:float} $data
     */
    public function createOrder(User $customer, array $data, ?string $problemPhotoPath = null): ServiceOrder
    {
        $date = now()->format('Ymd');

        // R13: nomor urut harian di dalam transaksi + retry saat bentrok unique
        for ($attempt = 0; $attempt < 6; $attempt++) {
            try {
                return DB::transaction(function () use ($customer, $data, $problemPhotoPath, $date, $attempt): ServiceOrder {
                    // Ambil kode terakhir hari ini (FOR UPDATE tidak boleh dengan agregat di PostgreSQL)
                    $lastCode = ServiceOrder::query()
                        ->where('order_code', 'like', "ORD-{$date}-%")
                        ->orderByDesc('order_code')
                        ->lockForUpdate()
                        ->value('order_code');
                    $last = $lastCode === null ? 0 : (int) substr($lastCode, -3);

                    $order = ServiceOrder::query()->create([
                        'order_code' => sprintf('ORD-%s-%03d', $date, $last + 1 + $attempt),
                        'customer_id' => $customer->id,
                        'device_category_id' => $data['device_category_id'],
                        'device_brand_model' => $data['device_brand_model'],
                        'complaint_description' => $data['complaint_description'],
                        'problem_photo' => $problemPhotoPath,
                        'handover_method' => $data['handover_method'],
                        'pickup_address' => $data['pickup_address'],
                        'pickup_lat' => $data['pickup_lat'],
                        'pickup_lng' => $data['pickup_lng'],
                        'status' => OrderStatus::Diajukan,
                        'delivery_fee' => 0,
                    ]);

                    $this->log($order, null, OrderStatus::Diajukan, $customer, 'Booking servis dibuat. Menunggu pemilihan teknisi dari radar.');

                    return $order;
                });
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new \RuntimeException('Gagal membuat kode pesanan unik, silakan coba lagi.');
    }

    /** K5: customer memilih teknisi dari radar; teknisi punya 10 menit untuk merespons. */
    public function selectTechnician(ServiceOrder $order, User $technician, User $actor): ServiceOrder
    {
        $this->expireIfNeeded($order);

        DB::transaction(function () use ($order, $technician, $actor): void {
            $locked = $this->lock($order);

            if (! $locked->isAwaitingTechnician()) {
                throw new InvalidOrderTransition('Pesanan ini sudah memiliki teknisi atau tidak lagi dapat dipilihkan teknisi.');
            }

            $distance = $this->matching->distanceIfEligible($technician, (float) $locked->pickup_lat, (float) $locked->pickup_lng);
            if ($distance === null) {
                throw new InvalidOrderTransition('Teknisi tidak lagi tersedia (offline, kuota penuh, atau di luar radius 15 km).');
            }

            $locked->forceFill([
                'technician_id' => $technician->id,
                'distance_km' => $distance,
                'delivery_fee' => $this->fees->calculateDeliveryFee($distance, $locked->handover_method),
                'expires_at' => now()->addMinutes((int) config('ezcell.response_timeout_minutes', 10)),
            ])->save();

            $this->note($locked, $actor, 'Customer memilih teknisi. Batas respons '.config('ezcell.response_timeout_minutes', 10).' menit (K5).');
        });

        $order->refresh()->load(['technician']);

        $this->notifier->send($order->technician, new StatusChangedMail(
            $order,
            'Permintaan servis baru',
            'Anda mendapat permintaan servis baru. Buka dashboard teknisi dan terima atau tolak dalam '.config('ezcell.response_timeout_minutes', 10).' menit.'
        ));

        return $order;
    }

    // ------------------------------------------------------------------
    // Lazy expiration (K5)
    // ------------------------------------------------------------------

    /** Kembalikan order ke radar jika teknisi tidak merespons sebelum expires_at. */
    public function expireIfNeeded(ServiceOrder $order): bool
    {
        if (! $order->isExpired()) {
            return false;
        }

        $expired = DB::transaction(function () use ($order): bool {
            $locked = $this->lock($order);

            if (! $locked->isExpired()) {
                return false;
            }

            $locked->forceFill([
                'technician_id' => null,
                'distance_km' => null,
                'delivery_fee' => 0,
                'expires_at' => null,
            ])->save();

            $this->note($locked, null, 'Teknisi tidak merespons dalam batas waktu. Pesanan kembali ke radar (K5).');

            return true;
        });

        if ($expired) {
            $order->refresh()->load('customer');
            $this->notifier->send($order->customer, new StatusChangedMail(
                $order,
                'Teknisi belum merespons',
                'Teknisi yang Anda pilih tidak merespons tepat waktu. Silakan pilih teknisi lain dari radar.'
            ));
        }

        return $expired;
    }

    /** Sapu semua order kedaluwarsa milik customer / teknisi tertentu (dipanggil saat halaman diakses). */
    public function expireStale(?int $customerId = null, ?int $technicianId = null): int
    {
        $query = ServiceOrder::query()
            ->where('status', OrderStatus::Diajukan->value)
            ->whereNotNull('technician_id')
            ->where('expires_at', '<', now());

        if ($customerId !== null) {
            $query->where('customer_id', $customerId);
        }
        if ($technicianId !== null) {
            $query->where('technician_id', $technicianId);
        }

        $count = 0;
        foreach ($query->get() as $order) {
            $count += $this->expireIfNeeded($order) ? 1 : 0;
        }

        return $count;
    }

    // ------------------------------------------------------------------
    // Aksi teknisi
    // ------------------------------------------------------------------

    public function acceptOrder(ServiceOrder $order, User $technician): ServiceOrder
    {
        $this->expireIfNeeded($order);

        DB::transaction(function () use ($order, $technician): void {
            $locked = $this->lock($order);

            if ($locked->status !== OrderStatus::Diajukan || $locked->technician_id !== $technician->id) {
                throw new InvalidOrderTransition('Pesanan tidak lagi menunggu respons Anda (mungkin sudah kedaluwarsa).');
            }

            if (! User::query()->whereKey($technician->id)->where('is_online', true)->exists()) {
                throw new InvalidOrderTransition('Aktifkan status Online sebelum menerima pesanan.');
            }

            // R3: kunci baris technician_profiles + update atomik WHERE < 2
            if (! $this->capacity->reserve($technician->id)) {
                throw new InvalidOrderTransition('Kuota aktif penuh (2/2) atau akun mitra belum terverifikasi.');
            }

            $this->move($locked, OrderStatus::Dikonfirmasi, $technician, 'Teknisi menerima order. Slot kuota terkunci.', [
                'accepted_at' => now(),
                'expires_at' => null,
            ]);
        });

        $order->refresh()->load('customer');
        $this->notifier->send($order->customer, new OrderConfirmedMail($order));

        return $order;
    }

    /** Teknisi menolak: order kembali ke radar tanpa teknisi. */
    public function rejectOrder(ServiceOrder $order, User $technician): ServiceOrder
    {
        DB::transaction(function () use ($order, $technician): void {
            $locked = $this->lock($order);

            if ($locked->status !== OrderStatus::Diajukan || $locked->technician_id !== $technician->id) {
                throw new InvalidOrderTransition('Pesanan tidak lagi menunggu respons Anda.');
            }

            $locked->forceFill([
                'technician_id' => null,
                'distance_km' => null,
                'delivery_fee' => 0,
                'expires_at' => null,
            ])->save();

            $this->note($locked, $technician, 'Teknisi menolak order. Pesanan kembali ke radar.');
        });

        $order->refresh()->load('customer');
        $this->notifier->send($order->customer, new StatusChangedMail(
            $order,
            'Teknisi menolak pesanan',
            'Teknisi yang Anda pilih tidak dapat menerima pesanan. Silakan pilih teknisi lain dari radar.'
        ));

        return $order;
    }

    /** DIKONFIRMASI -> DIJEMPUT_DIANTAR: perangkat dijemput atau diterima di workshop. */
    public function markDeviceReceived(ServiceOrder $order, User $technician): ServiceOrder
    {
        DB::transaction(function () use ($order, $technician): void {
            $locked = $this->lock($order);
            $this->assertTechnician($locked, $technician);

            $note = $locked->handover_method === HandoverMethod::PickupDelivery
                ? 'Perangkat dijemput oleh teknisi.'
                : 'Perangkat diantar customer dan diterima di workshop.';

            $this->move($locked, OrderStatus::DijemputDiantar, $technician, $note);
        });

        return $order->refresh();
    }

    /**
     * Diagnosis + estimasi biaya -> DIPROSES Tahap A (Approval Gate).
     * Boleh direvisi selama approval masih pending.
     *
     * @param array{diagnosis_note:string, service_fee:int, sparepart_fee:int} $data
     */
    public function submitDiagnosis(ServiceOrder $order, User $technician, array $data): ServiceOrder
    {
        DB::transaction(function () use ($order, $technician, $data): void {
            $locked = $this->lock($order);
            $this->assertTechnician($locked, $technician);

            $existing = OrderEstimation::query()->where('service_order_id', $locked->id)->first();
            $canRevise = $locked->status === OrderStatus::Diproses && $existing?->approval_status === ApprovalStatus::Pending;

            if ($locked->status !== OrderStatus::DijemputDiantar && ! $canRevise) {
                throw new InvalidOrderTransition('Diagnosis hanya dapat diinput setelah perangkat diterima dan sebelum customer menyetujui.');
            }

            $b = $this->fees->calculateOrderBreakdown((int) $data['service_fee'], (int) $data['sparepart_fee'], (int) $locked->delivery_fee);

            OrderEstimation::query()->updateOrCreate(
                ['service_order_id' => $locked->id],
                [
                    'diagnosis_note' => $data['diagnosis_note'],
                    'service_fee' => $b['service_fee'],
                    'sparepart_fee' => $b['sparepart_fee'],
                    'platform_service_fee' => $b['platform_service_fee'],
                    'total_amount' => $b['total_amount'],
                    'approval_status' => ApprovalStatus::Pending,
                    'responded_at' => null,
                ],
            );

            if ($locked->status === OrderStatus::DijemputDiantar) {
                $this->move($locked, OrderStatus::Diproses, $technician, 'Diagnosis selesai. Rincian biaya dikirim ke Approval Gate customer.');
            } else {
                $this->note($locked, $technician, 'Teknisi merevisi diagnosis dan rincian biaya.');
            }
        });

        $order->refresh()->load(['customer', 'estimation']);
        $this->notifier->send($order->customer, new EstimationReadyMail($order));

        return $order;
    }

    /** K2: unggah foto QC = perbaikan selesai & tombol bayar dibuka. $qcPath sudah tersimpan di disk privat. */
    public function markRepairDone(ServiceOrder $order, User $technician, string $qcPath): ServiceOrder
    {
        DB::transaction(function () use ($order, $technician, $qcPath): void {
            $locked = $this->lock($order);
            $this->assertTechnician($locked, $technician);

            $estimation = OrderEstimation::query()->where('service_order_id', $locked->id)->first();

            if ($locked->status !== OrderStatus::Diproses || $estimation?->approval_status !== ApprovalStatus::Approved) {
                throw new InvalidOrderTransition('Perbaikan tidak boleh dimulai sebelum customer menyetujui estimasi.');
            }

            if (Payment::query()->where('service_order_id', $locked->id)->where('payment_status', PaymentStatus::Settlement->value)->exists()) {
                throw new InvalidOrderTransition('Pesanan sudah dibayar.');
            }

            $locked->forceFill(['qc_photo' => $qcPath])->save();
            $this->note($locked, $technician, 'Perbaikan selesai. Foto QC diunggah, pembayaran dibuka (K2).');
        });

        $order->refresh()->load('customer');
        $this->notifier->send($order->customer, new StatusChangedMail(
            $order,
            'Perbaikan selesai, silakan bayar',
            'Perbaikan perangkat Anda selesai dan foto Quality Control sudah diunggah. Anda dapat melakukan pembayaran sekarang.'
        ));

        return $order;
    }

    /** K4/K6: teknisi mengonfirmasi perangkat sudah dikembalikan ke customer. */
    public function confirmDeviceReturned(ServiceOrder $order, User $technician): ServiceOrder
    {
        DB::transaction(function () use ($order, $technician): void {
            $locked = $this->lock($order);
            $this->assertTechnician($locked, $technician);

            if ($locked->device_returned_at !== null) {
                throw new InvalidOrderTransition('Pengembalian perangkat sudah dikonfirmasi.');
            }

            $estimation = OrderEstimation::query()->where('service_order_id', $locked->id)->first();
            $paid = Payment::query()->where('service_order_id', $locked->id)->where('payment_status', PaymentStatus::Settlement->value)->exists();

            if ($locked->status === OrderStatus::Dibatalkan && $estimation?->approval_status === ApprovalStatus::Rejected) {
                $locked->forceFill(['device_returned_at' => now()])->save();
                $this->note($locked, $technician, 'Perangkat dikembalikan ke customer setelah estimasi ditolak (K6).');
                $this->capacity->releaseForOrder($locked->id);

                return;
            }

            if ($locked->status === OrderStatus::Diproses && $paid) {
                $locked->forceFill(['device_returned_at' => now()])->save();
                $this->note($locked, $technician, 'Teknisi mengonfirmasi perangkat telah dikembalikan.');

                return;
            }

            throw new InvalidOrderTransition('Pengembalian perangkat baru dapat dikonfirmasi setelah pembayaran lunas atau pembatalan estimasi.');
        });

        $this->tryComplete($order->id);

        return $order->refresh();
    }

    // ------------------------------------------------------------------
    // Aksi customer
    // ------------------------------------------------------------------

    /** Approval Gate. Tolak = DIBATALKAN tanpa penalti (K6). */
    public function respondEstimation(ServiceOrder $order, User $customer, bool $approve): ServiceOrder
    {
        DB::transaction(function () use ($order, $customer, $approve): void {
            $locked = $this->lock($order);
            $estimation = OrderEstimation::query()->where('service_order_id', $locked->id)->lockForUpdate()->first();

            if ($locked->status !== OrderStatus::Diproses || $estimation?->approval_status !== ApprovalStatus::Pending) {
                throw new InvalidOrderTransition('Tidak ada estimasi yang menunggu keputusan Anda.');
            }

            if ($approve) {
                $estimation->forceFill(['approval_status' => ApprovalStatus::Approved, 'responded_at' => now()])->save();
                $this->note($locked, $customer, 'Customer menyetujui estimasi biaya. Perbaikan dapat dimulai.');

                return;
            }

            $estimation->forceFill(['approval_status' => ApprovalStatus::Rejected, 'responded_at' => now()])->save();
            $this->move($locked, OrderStatus::Dibatalkan, $customer, 'Estimasi ditolak customer tanpa biaya penalti (K6). Perangkat wajib dikembalikan.', [
                'cancelled_at' => now(),
                'cancel_reason' => 'Estimasi biaya ditolak customer.',
            ]);
        });

        $order->refresh()->load('technician');
        $this->notifier->send($order->technician, new StatusChangedMail(
            $order,
            $approve ? 'Estimasi disetujui' : 'Estimasi ditolak',
            $approve
                ? 'Customer menyetujui estimasi. Silakan mulai perbaikan lalu unggah foto QC.'
                : 'Customer menolak estimasi. Mohon kembalikan perangkat dan konfirmasi pengembalian di dashboard.'
        ));

        return $order;
    }

    /** Customer membatalkan sebelum perangkat berpindah tangan (DIAJUKAN / DIKONFIRMASI). */
    public function cancelByCustomer(ServiceOrder $order, User $customer, ?string $reason = null): ServiceOrder
    {
        DB::transaction(function () use ($order, $customer, $reason): void {
            $locked = $this->lock($order);

            if (! in_array($locked->status, [OrderStatus::Diajukan, OrderStatus::Dikonfirmasi], true)) {
                throw new InvalidOrderTransition('Pesanan tidak dapat dibatalkan lagi karena perangkat sudah diproses.');
            }

            $this->move($locked, OrderStatus::Dibatalkan, $customer, 'Pesanan dibatalkan customer.', [
                'cancelled_at' => now(),
                'cancel_reason' => $reason ?: 'Dibatalkan oleh customer.',
                'expires_at' => null,
            ]);

            $this->capacity->releaseForOrder($locked->id); // perangkat belum berpindah: slot langsung lepas
        });

        return $order->refresh();
    }

    // ------------------------------------------------------------------
    // Pembayaran -> penyelesaian
    // ------------------------------------------------------------------

    /** Dipanggil PaymentService setelah webhook settlement valid. */
    public function onPaymentSettled(ServiceOrder $order): void
    {
        DB::transaction(function () use ($order): void {
            $locked = $this->lock($order);
            $this->note($locked, null, 'Pembayaran lunas terverifikasi webhook Midtrans (SHA-512).');
        });

        $order->refresh()->load('customer');
        $this->notifier->send($order->customer, new PaymentSuccessMail($order));

        $this->tryComplete($order->id);
    }

    /**
     * K4: SELESAI hanya jika pembayaran settlement DAN perangkat dikonfirmasi kembali.
     * Slot dilepas 1x (idempoten) lalu otomatis lanjut ke BERGARANSI.
     */
    public function tryComplete(int $orderId): bool
    {
        $completed = DB::transaction(function () use ($orderId): bool {
            $order = ServiceOrder::query()->whereKey($orderId)->lockForUpdate()->first();

            if ($order === null || $order->status !== OrderStatus::Diproses || $order->device_returned_at === null) {
                return false;
            }

            $paid = Payment::query()->where('service_order_id', $order->id)
                ->where('payment_status', PaymentStatus::Settlement->value)->exists();
            if (! $paid) {
                return false;
            }

            $this->move($order, OrderStatus::Selesai, null, 'Pembayaran lunas dan perangkat dikembalikan. Pesanan selesai.', ['completed_at' => now()]);
            $this->capacity->releaseForOrder($order->id);

            $this->warranty->issueFor($order);
            $this->move($order, OrderStatus::Bergaransi, null, 'E-receipt dan sertifikat garansi digital diterbitkan otomatis.');

            return true;
        });

        if ($completed) {
            $order = ServiceOrder::query()->with(['customer', 'technician', 'warranty'])->find($orderId);
            $this->notifier->send($order?->customer, new StatusChangedMail(
                $order,
                'Pesanan selesai dan bergaransi',
                'Terima kasih! E-receipt dan sertifikat garansi Anda sudah tersedia. Jangan lupa memberi ulasan.'
            ));
        }

        return $completed;
    }

    // ------------------------------------------------------------------
    // Internal
    // ------------------------------------------------------------------

    private function lock(ServiceOrder $order): ServiceOrder
    {
        return ServiceOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
    }

    private function assertTechnician(ServiceOrder $order, User $technician): void
    {
        if ($order->technician_id !== $technician->id) {
            throw new InvalidOrderTransition('Pesanan ini bukan milik Anda.');
        }
    }

    /** @param array<string, mixed> $attributes */
    private function move(ServiceOrder $order, OrderStatus $to, ?User $actor, string $note, array $attributes = []): void
    {
        $from = $order->status;

        if (! $from->canTransitionTo($to)) {
            throw new InvalidOrderTransition("Transisi {$from->value} ke {$to->value} tidak diizinkan.");
        }

        $order->forceFill(['status' => $to] + $attributes)->save();
        $this->log($order, $from, $to, $actor, $note);
    }

    private function note(ServiceOrder $order, ?User $actor, string $note): void
    {
        $this->log($order, $order->status, $order->status, $actor, $note);
    }

    private function log(ServiceOrder $order, ?OrderStatus $from, OrderStatus $to, ?User $actor, string $note): void
    {
        OrderStatusLog::query()->create([
            'service_order_id' => $order->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'actor_id' => $actor?->id,
            'note' => $note,
        ]);
    }
}
