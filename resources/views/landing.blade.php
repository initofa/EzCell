<x-layouts.app title="Servis HP dan Laptop On-Demand">
    <div class="bento-grid">
        <x-glass-card variant="hero" span="7">
            <div class="stack-md">
                <h1 class="hero-title">Servis HP dan laptop transparan dari teknisi terdekat.</h1>
                <p class="lead">
                    Setujui rincian biaya sebelum perbaikan berjalan, periksa bukti foto Quality Control, lalu bayar aman via Midtrans dengan sertifikat garansi digital otomatis.
                </p>
                <div class="row-wrap">
                    @auth
                        <a class="btn btn--primary" href="{{ route('dashboard') }}">Buka Dashboard</a>
                    @else
                        <a class="btn btn--primary" href="{{ route('register') }}">Pesan Servis Sekarang</a>
                        <a class="btn btn--glass" href="{{ route('register.technician') }}">Daftar Mitra Teknisi</a>
                    @endauth
                </div>
            </div>
            <hr class="rule" />
            <div class="bento-sub-3">
                <div><strong class="tabular">Batas 2 order</strong><p class="muted">Kuota teknisi dikunci agar pengerjaan fokus.</p></div>
                <div><strong class="tabular">Rp0 penalti</strong><p class="muted">Tolak estimasi diagnosis tanpa biaya batal.</p></div>
                <div><strong class="tabular">Garansi digital</strong><p class="muted">Terbit otomatis setelah pembayaran lunas.</p></div>
            </div>
        </x-glass-card>

        <x-glass-card variant="tinted" span="5">
            <div x-data="feeSimulator">
                <h2 class="tile-title">Simulasi Tarif Ongkir</h2>
                <p class="muted">Estimasi ongkos kirim pulang pergi sebelum membuat pesanan.</p>

                <div class="stack-md">
                    <div class="segmented segmented--full" role="group" aria-label="Pilih metode pengantaran">
                        <button type="button" class="segmented__btn" :class="{ 'is-active': method === 'pickup_delivery' }" @click="method = 'pickup_delivery'">Pickup &amp; Delivery</button>
                        <button type="button" class="segmented__btn" :class="{ 'is-active': method === 'drop_off' }" @click="method = 'drop_off'">Drop-off Workshop</button>
                    </div>

                    <div class="field">
                        <div class="row-between">
                            <label class="field__label" for="simDistance">Jarak sekali jalan ke workshop</label>
                            <strong class="tabular" x-text="km(distance)">4,2&nbsp;km</strong>
                        </div>
                        <input id="simDistance" class="liquid-range" type="range" min="0.5" max="15" step="0.1" x-model.number="distance" />
                        <div class="row-between"><span class="muted">0,5&nbsp;km</span><span class="muted">Batas radar 15&nbsp;km</span></div>
                    </div>

                    <hr class="rule" />

                    <div class="row-between">
                        <div>
                            <div class="muted">Estimasi ongkir total (PP)</div>
                            <div class="price-hero tabular" x-text="fee === null ? '...' : rupiah(fee)" aria-live="polite">Rp13.000</div>
                        </div>
                        <span class="status-pill status-pill--info" x-text="method === 'drop_off' ? 'Drop-off Gratis' : 'Tarif PP'">Tarif PP</span>
                    </div>
                    <p class="muted" x-text="method === 'drop_off' ? 'Anda mengantar dan mengambil perangkat langsung ke workshop (ongkir Rp0).' : 'Minimal Rp8.000 untuk jarak hingga 2 km, lalu Rp3.000 per km dibulatkan ke atas kelipatan Rp500.'"></p>

                    <ul class="ledger-list">
                        <li class="ledger-row"><span class="muted">Biaya layanan platform tetap</span><strong class="tabular">Rp5.000</strong></li>
                        <li class="ledger-row"><span class="muted">Waktu pembayaran</span><strong>Setelah foto QC terunggah</strong></li>
                    </ul>
                </div>
            </div>
        </x-glass-card>

        <x-glass-card span="8">
            <h2 class="section-title">Alur Kerja Empat Tahap</h2>
            <ol class="step-list">
                <li><strong>Booking dan Pin Lokasi</strong><p class="muted">Pilih kerusakan HP atau laptop, unggah foto kondisi, lalu geser pin peta untuk lokasi Anda.</p></li>
                <li><strong>Radar Teknisi Terverifikasi</strong><p class="muted">Sistem menyaring mitra online dalam radius 15 km dengan slot aktif kurang dari dua order.</p></li>
                <li><strong>Approval Gate dan Foto QC</strong><p class="muted">Teknisi mengirim rincian biaya jasa dan suku cadang. Perbaikan dimulai setelah Anda setujui.</p></li>
                <li><strong>Midtrans dan Garansi Resmi</strong><p class="muted">Bayar setelah foto hasil QC tersedia. E-receipt serta sertifikat garansi aktif otomatis.</p></li>
            </ol>
        </x-glass-card>

        <x-glass-card variant="sapphire" span="4">
            <h2 class="tile-title">Tanpa Biaya Tersembunyi</h2>
            <p class="muted">Seluruh kalkulasi uang dilakukan dalam bilangan bulat Rupiah di server agar nominal tagihan selalu sinkron.</p>
            <dl class="dl-grid">
                <div><dt>Timeout respons</dt><dd class="tabular">{{ config('ezcell.response_timeout_minutes') }} menit</dd></div>
                <div><dt>Verifikasi bayar</dt><dd>Webhook SHA-512</dd></div>
                <div><dt>Dokumen mitra</dt><dd>Bucket privat</dd></div>
                <div><dt>Privasi data</dt><dd>Patuh UU PDP</dd></div>
            </dl>
        </x-glass-card>

        @if ($categories->isNotEmpty())
            <x-glass-card span="12">
                <h2 class="section-title">Layanan Populer</h2>
                <div class="glass-table-wrap">
                    <table class="glass-table">
                        <thead><tr><th>Perangkat</th><th>Jenis kerusakan</th><th class="num-right">Estimasi mulai dari</th></tr></thead>
                        <tbody>
                            @foreach ($categories as $c)
                                <tr><td>{{ $c->device_type }}</td><td>{{ $c->damage_name }}</td><td class="num-right">@rupiah($c->estimated_base_price)</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="muted">Estimasi awal hanya acuan. Biaya final ditentukan teknisi setelah diagnosis dan baru berlaku setelah Anda setujui.</p>
            </x-glass-card>
        @endif
    </div>
</x-layouts.app>
