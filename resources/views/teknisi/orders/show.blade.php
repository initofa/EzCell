@php
    use App\Enums\ApprovalStatus;
    use App\Enums\OrderStatus;
    $est = $order->estimation;
    $secondsLeft = ($order->status === OrderStatus::Diajukan && $order->expires_at) ? max(0, (int) now()->diffInSeconds($order->expires_at, false)) : null;
@endphp
<x-layouts.app title="Order {{ $order->order_code }}" heading="Order {{ $order->order_code }}" meta="Aktor: Teknisi">
    <div class="bento-grid">
        <x-glass-card span="12">
            <x-status-stepper :current="$order->status->stepIndex()" :cancelled="$order->status === OrderStatus::Dibatalkan" />
            <span class="status-pill {{ $order->status->pillClass() }}">{{ $order->status->label() }}</span>
        </x-glass-card>

        <x-glass-card span="7">
            <h2 class="section-title">Detail Pesanan</h2>
            <dl class="dl-grid">
                <div><dt>Customer</dt><dd>{{ $order->customer->name }}</dd></div>
                <div><dt>Perangkat</dt><dd>{{ $order->device_brand_model }}</dd></div>
                <div><dt>Kerusakan</dt><dd>{{ $order->deviceCategory->damage_name }}</dd></div>
                <div><dt>Metode</dt><dd>{{ $order->handover_method->label() }}</dd></div>
                <div><dt>Jarak</dt><dd class="tabular">{{ $order->distance_km }} km</dd></div>
                <div><dt>Ongkos kirim</dt><dd class="tabular">@rupiah($order->delivery_fee)</dd></div>
            </dl>
            <p class="muted">{{ $order->complaint_description }}</p>
            <p class="muted">Lokasi: {{ $order->pickup_address }}</p>
            @if ($order->problem_photo)
                <img class="proof-img" src="{{ route('files.order', [$order, 'problem']) }}" alt="Foto kerusakan dari customer" loading="lazy" />
            @endif
        </x-glass-card>

        {{-- Aksi berdasarkan status --}}
        <x-glass-card span="5" variant="sapphire">
            <h2 class="section-title">Tindakan</h2>

            @if ($order->status === OrderStatus::Diajukan)
                <div x-data="countdown({{ $secondsLeft ?? 0 }})" class="row-between">
                    <span class="muted">Sisa waktu respons</span><span class="timer-pill tabular" x-text="label">--:--</span>
                </div>
                <div class="form-actions">
                    <form method="POST" action="{{ route('teknisi.orders.accept', $order) }}" class="inline-form">@csrf<button class="btn btn--primary" type="submit">Terima Order</button></form>
                    <form method="POST" action="{{ route('teknisi.orders.reject', $order) }}" class="inline-form">@csrf<button class="btn btn--danger-soft" type="submit">Tolak</button></form>
                </div>

            @elseif ($order->status === OrderStatus::Dikonfirmasi)
                <p class="muted">{{ $order->handover_method->label() }}: tandai setelah perangkat berada di tangan Anda.</p>
                <form method="POST" action="{{ route('teknisi.orders.receive', $order) }}">@csrf<button class="btn btn--primary" type="submit">Perangkat Sudah Diterima</button></form>

            @elseif ($order->status === OrderStatus::DijemputDiantar || ($order->status === OrderStatus::Diproses && $est?->approval_status === ApprovalStatus::Pending))
                <p class="muted">{{ $est ? 'Estimasi menunggu keputusan customer. Anda dapat merevisinya.' : 'Periksa perangkat lalu kirim diagnosis dan rincian biaya ke Approval Gate.' }}</p>

            @elseif ($order->status === OrderStatus::Diproses && $est?->approval_status === ApprovalStatus::Approved && ! $order->qc_photo)
                <p class="muted">Estimasi disetujui. Kerjakan perbaikan, lalu unggah foto QC untuk membuka pembayaran.</p>

            @elseif ($order->status === OrderStatus::Diproses && $order->isReadyForPayment() && ! $order->isPaid())
                <p class="muted">Foto QC sudah diunggah. Menunggu customer membayar.</p>

            @elseif ($order->status === OrderStatus::Diproses && $order->isPaid())
                <p class="muted">Pembayaran lunas. Serahkan perangkat ke customer lalu konfirmasi.</p>
                <form method="POST" action="{{ route('teknisi.orders.returned', $order) }}">@csrf<button class="btn btn--primary" type="submit">Konfirmasi Perangkat Dikembalikan</button></form>

            @elseif ($order->status === OrderStatus::Dibatalkan && $order->hasDeviceInCustody())
                <p class="muted">Estimasi ditolak (tanpa penalti). Kembalikan perangkat ke customer. Slot Anda dilepas setelah konfirmasi.</p>
                <form method="POST" action="{{ route('teknisi.orders.returned', $order) }}">@csrf<button class="btn btn--primary" type="submit">Konfirmasi Perangkat Dikembalikan</button></form>

            @else
                <p class="muted">Tidak ada tindakan yang diperlukan.</p>
            @endif
        </x-glass-card>

        {{-- Layar 6: form diagnosis & biaya --}}
        @if ($order->status === OrderStatus::DijemputDiantar || ($order->status === OrderStatus::Diproses && $est?->approval_status === ApprovalStatus::Pending))
            <x-glass-card span="7">
                <h2 class="section-title">Diagnosis dan Rincian Biaya</h2>
                <form method="POST" action="{{ route('teknisi.diagnosis.store', $order) }}" class="stack-md"
                      x-data="breakdownPreview({ delivery: {{ $order->delivery_fee }}, service: {{ old('service_fee', $est?->service_fee ?? 0) }}, sparepart: {{ old('sparepart_fee', $est?->sparepart_fee ?? 0) }} })">
                    @csrf
                    <div class="field">
                        <label class="field__label" for="diagnosis_note">Hasil pengecekan teknis</label>
                        <textarea id="diagnosis_note" name="diagnosis_note" class="textarea" rows="4" required minlength="10">{{ old('diagnosis_note', $est?->diagnosis_note) }}</textarea>
                    </div>
                    <div class="bento-sub-2">
                        <div class="field">
                            <label class="field__label" for="service_fee">Biaya jasa (Rp)</label>
                            <input id="service_fee" name="service_fee" class="input tabular" type="number" min="0" step="1" required x-model.number="service" inputmode="numeric" />
                        </div>
                        <div class="field">
                            <label class="field__label" for="sparepart_fee">Biaya suku cadang (Rp)</label>
                            <input id="sparepart_fee" name="sparepart_fee" class="input tabular" type="number" min="0" step="1" required x-model.number="sparepart" inputmode="numeric" />
                        </div>
                    </div>
                    <button class="btn btn--primary" type="submit">{{ $est ? 'Perbarui Estimasi' : 'Kirim ke Approval Gate' }}</button>

                    <template x-if="b">
                        <ul class="ledger-list" aria-live="polite">
                            <li class="ledger-row"><span class="muted">Ongkos kirim</span><strong class="tabular" x-text="rupiah(b.delivery_fee)"></strong></li>
                            <li class="ledger-row"><span class="muted">Biaya layanan platform</span><strong class="tabular" x-text="rupiah(b.platform_service_fee)"></strong></li>
                            <li class="ledger-row ledger-row--total"><span>Total tagihan customer</span><strong class="tabular" x-text="rupiah(b.total_amount)"></strong></li>
                            <li class="ledger-row"><span class="muted">Komisi platform (10% jasa + biaya layanan)</span><strong class="tabular" x-text="rupiah(b.platform_fee)"></strong></li>
                            <li class="ledger-row"><span class="muted">Pendapatan Anda</span><strong class="tabular" x-text="rupiah(b.technician_earning)"></strong></li>
                        </ul>
                    </template>
                </form>
            </x-glass-card>
        @elseif ($est)
            <x-glass-card span="7">
                <h2 class="section-title">Estimasi Terkirim</h2>
                <p class="muted">{{ $est->diagnosis_note }}</p>
                @include('partials.breakdown', ['estimation' => $est, 'deliveryFee' => $order->delivery_fee])
            </x-glass-card>
        @endif

        {{-- Upload QC setelah approval --}}
        @if ($order->status === OrderStatus::Diproses && $est?->approval_status === ApprovalStatus::Approved && ! $order->isPaid())
            <x-glass-card span="5">
                <h2 class="section-title">Foto Quality Control</h2>
                @if ($order->qc_photo)
                    <img class="proof-img" src="{{ route('files.order', [$order, 'qc']) }}" alt="Foto QC terunggah" loading="lazy" />
                @endif
                <form method="POST" action="{{ route('teknisi.progress.store', $order) }}" enctype="multipart/form-data" class="stack-md">
                    @csrf
                    <x-field name="qc_photo" label="{{ $order->qc_photo ? 'Ganti foto QC' : 'Unggah foto hasil perbaikan' }}" type="file" required accept=".jpg,.jpeg,.png,.webp" hint="Maksimal 2 MB (dikompresi otomatis). Mengunggah foto QC menandai perbaikan selesai dan membuka tombol bayar customer." />
                    <button class="btn btn--primary" type="submit">{{ $order->qc_photo ? 'Perbarui Foto QC' : 'Unggah dan Tandai Siap Dibayar' }}</button>
                </form>
            </x-glass-card>
        @endif

        <x-glass-card span="12">
            <h2 class="section-title">Riwayat Status</h2>
            @include('partials.timeline', ['logs' => $order->statusLogs])
        </x-glass-card>
    </div>
</x-layouts.app>
