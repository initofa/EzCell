@php
    use App\Enums\ApprovalStatus;
    use App\Enums\OrderStatus;
    $est = $order->estimation;
    $pay = $order->payment;
    $secondsLeft = ($order->status === OrderStatus::Diajukan && $order->expires_at) ? max(0, (int) now()->diffInSeconds($order->expires_at, false)) : null;
@endphp
<x-layouts.app title="Pesanan {{ $order->order_code }}" heading="Pesanan {{ $order->order_code }}" meta="Aktor: Customer">
    <div class="bento-grid">
        <x-glass-card span="12">
            <x-status-stepper :current="$order->status->stepIndex()" :cancelled="$order->status === OrderStatus::Dibatalkan" />
            <div class="row-between">
                <span class="status-pill {{ $order->status->pillClass() }}">{{ $order->status->label() }}</span>
                @if ($order->status === OrderStatus::Dibatalkan)
                    <span class="muted">{{ $order->cancel_reason }}</span>
                @endif
            </div>
        </x-glass-card>

        {{-- Tahap pemilihan teknisi / menunggu respons --}}
        @if ($order->isAwaitingTechnician())
            <x-glass-card variant="tinted" span="12">
                <div class="row-between">
                    <div><h2 class="tile-title">Pilih teknisi</h2><p class="muted">Pesanan belum memiliki teknisi. Pilih dari radar terdekat.</p></div>
                    <a class="btn btn--primary" href="{{ route('customer.orders.radar', $order) }}">Buka Radar</a>
                </div>
            </x-glass-card>
        @elseif ($secondsLeft !== null)
            <x-glass-card variant="tinted" span="12">
                <div class="row-between" x-data="countdown({{ $secondsLeft }})">
                    <div>
                        <h2 class="tile-title">Menunggu respons teknisi</h2>
                        <p class="muted">{{ $order->technician?->technicianProfile?->workshop_name }} punya batas waktu respons. Jika terlewat, pesanan kembali ke radar.</p>
                    </div>
                    <span class="timer-pill tabular" x-text="label">--:--</span>
                </div>
            </x-glass-card>
        @endif

        <x-glass-card span="7">
            <h2 class="section-title">Detail Servis</h2>
            <dl class="dl-grid">
                <div><dt>Perangkat</dt><dd>{{ $order->device_brand_model }}</dd></div>
                <div><dt>Kerusakan</dt><dd>{{ $order->deviceCategory->damage_name }}</dd></div>
                <div><dt>Metode</dt><dd>{{ $order->handover_method->label() }}</dd></div>
                <div><dt>Jarak</dt><dd class="tabular">{{ $order->distance_km ? Str::replace('.', ',', (string) $order->distance_km).' km' : '-' }}</dd></div>
                <div><dt>Teknisi</dt><dd>{{ $order->technician?->technicianProfile?->workshop_name ?? '-' }}</dd></div>
                <div><dt>Ongkos kirim</dt><dd class="tabular">@rupiah($order->delivery_fee)</dd></div>
            </dl>
            <p class="muted">{{ $order->complaint_description }}</p>
            <p class="muted">Lokasi: {{ $order->pickup_address }}</p>
            @if ($order->problem_photo)
                <img class="proof-img" src="{{ route('files.order', [$order, 'problem']) }}" alt="Foto kerusakan perangkat" loading="lazy" />
            @endif
            @can('cancel', $order)
                <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
                    @csrf
                    <button type="submit" class="btn btn--danger-soft btn--sm">Batalkan Pesanan</button>
                </form>
            @endcan
        </x-glass-card>

        {{-- Approval Gate (Layar 7) --}}
        @if ($est)
            <x-glass-card variant="{{ $est->approval_status === ApprovalStatus::Pending ? 'sapphire' : 'default' }}" span="5">
                <div class="row-between">
                    <h2 class="section-title">Diagnosis dan Estimasi</h2>
                    <span class="status-pill {{ $est->approval_status === ApprovalStatus::Approved ? 'status-pill--success' : ($est->approval_status === ApprovalStatus::Rejected ? 'status-pill--danger' : 'status-pill--warning') }}">
                        {{ ['pending' => 'Menunggu keputusan Anda', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$est->approval_status->value] }}
                    </span>
                </div>
                <p class="muted">{{ $est->diagnosis_note }}</p>
                @include('partials.breakdown', ['estimation' => $est, 'deliveryFee' => $order->delivery_fee])

                @if ($est->approval_status === ApprovalStatus::Pending && $order->status === OrderStatus::Diproses)
                    <p class="muted">Perbaikan tidak dimulai sebelum Anda menyetujui. Menolak estimasi tidak dikenai biaya.</p>
                    <div class="form-actions">
                        <form method="POST" action="{{ route('customer.estimation.approve', $order) }}" class="inline-form">@csrf
                            <button class="btn btn--primary" type="submit">Setujui Estimasi</button>
                        </form>
                        <form method="POST" action="{{ route('customer.estimation.reject', $order) }}" class="inline-form" onsubmit="return confirm('Tolak estimasi? Perangkat akan dikembalikan tanpa biaya.')">@csrf
                            <button class="btn btn--danger-soft" type="submit">Tolak</button>
                        </form>
                    </div>
                @endif
            </x-glass-card>
        @endif

        {{-- QC & Pembayaran --}}
        @if ($order->qc_photo)
            <x-glass-card span="6">
                <h2 class="section-title">Bukti Foto QC</h2>
                <img class="proof-img" src="{{ route('files.order', [$order, 'qc']) }}" alt="Foto hasil Quality Control" loading="lazy" />
            </x-glass-card>
        @endif

        @if ($order->isReadyForPayment() || $pay)
            <x-glass-card span="6" variant="tinted">
                <h2 class="section-title">Pembayaran</h2>
                @if ($pay?->isSettled())
                    <p><span class="status-pill status-pill--success">Lunas</span></p>
                    <p class="muted">Dibayar {{ $pay->paid_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }} via {{ $pay->payment_type ?? 'Midtrans' }}.</p>
                    <a class="btn btn--glass" href="{{ route('receipts.show', $order) }}">Lihat E-Receipt</a>
                    @if ($order->status === OrderStatus::Diproses)
                        <p class="muted">Menunggu teknisi mengonfirmasi perangkat dikembalikan kepada Anda.</p>
                    @endif
                @elseif ($order->isReadyForPayment())
                    <div class="row-between"><span class="muted">Total tagihan</span><strong class="price-hero tabular">@rupiah($est->total_amount)</strong></div>
                    <div x-data="snapPay({ url: '{{ route('customer.payment.store', $order) }}' })" class="stack-sm">
                        <button type="button" class="btn btn--primary btn--block" @click="pay()" :disabled="busy"><span x-text="busy ? 'Memproses...' : 'Bayar Sekarang'">Bayar Sekarang</span></button>
                        <p class="field__error" x-show="error" x-text="error" role="alert"></p>
                    </div>
                    @if ($pay)
                        <p class="muted">Status transaksi: {{ $pay->payment_status->label() }}. Status lunas hanya diperbarui oleh konfirmasi resmi Midtrans.</p>
                        <form method="POST" action="{{ route('customer.payment.sync', $order) }}">@csrf
                            <button class="btn btn--glass btn--sm" type="submit">Periksa Status Pembayaran</button>
                        </form>
                    @endif
                @endif
            </x-glass-card>
        @endif

        {{-- Garansi, ulasan, komplain (Layar 8) --}}
        @if ($order->warranty)
            <x-glass-card span="6" variant="sapphire">
                <h2 class="section-title">Garansi Digital</h2>
                <dl class="dl-grid">
                    <div><dt>Kode</dt><dd><code class="code-id">{{ $order->warranty->warranty_code }}</code></dd></div>
                    <div><dt>Berlaku sampai</dt><dd class="tabular">{{ $order->warranty->valid_until->format('d/m/Y') }}</dd></div>
                </dl>
                <a class="btn btn--glass" href="{{ route('warranty.show', $order) }}">Lihat Sertifikat</a>
            </x-glass-card>

            <x-glass-card span="6">
                <h2 class="section-title">Ulasan</h2>
                @if ($order->warranty->reviewed_at)
                    <p><strong class="tabular">{{ $order->warranty->rating }} dari 5</strong></p>
                    <p class="muted">{{ $order->warranty->review_text ?: 'Tanpa komentar.' }}</p>
                @else
                    <form method="POST" action="{{ route('customer.review.store', $order) }}" class="stack-md">
                        @csrf
                        <div class="field">
                            <label class="field__label" for="rating">Rating</label>
                            <select id="rating" name="rating" class="select" required>
                                @foreach ([5 => '5 - Sangat memuaskan', 4 => '4 - Memuaskan', 3 => '3 - Baik', 2 => '2 - Cukup', 1 => '1 - Kurang'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('rating', 5) == $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label class="field__label" for="review_text">Ulasan (opsional)</label>
                            <textarea id="review_text" name="review_text" class="textarea" rows="3" maxlength="1000">{{ old('review_text') }}</textarea>
                        </div>
                        <button class="btn btn--primary" type="submit">Kirim Ulasan</button>
                    </form>
                @endif
            </x-glass-card>
        @endif

        @can('complain', $order)
            <x-glass-card span="12">
                <h2 class="section-title">Ada Kendala?</h2>
                @foreach ($order->complaints as $c)
                    <p class="row-wrap"><span class="status-pill {{ $c->status->pillClass() }}">{{ $c->status->label() }}</span> <span class="muted">{{ $c->description }}</span></p>
                    @if ($c->resolution_note)<p class="muted">Tanggapan Admin: {{ $c->resolution_note }}</p>@endif
                @endforeach
                <details>
                    <summary class="link-strong">Laporkan komplain baru</summary>
                    <form method="POST" action="{{ route('customer.complaints.store', $order) }}" class="stack-md">
                        @csrf
                        <div class="field">
                            <label class="field__label" for="complaint">Jelaskan kendala Anda</label>
                            <textarea id="complaint" name="description" class="textarea" rows="3" required minlength="10"></textarea>
                        </div>
                        <button class="btn btn--glass" type="submit">Kirim Komplain</button>
                    </form>
                </details>
            </x-glass-card>
        @endcan

        <x-glass-card span="12">
            <h2 class="section-title">Riwayat Status</h2>
            @include('partials.timeline', ['logs' => $order->statusLogs])
        </x-glass-card>
    </div>
</x-layouts.app>
