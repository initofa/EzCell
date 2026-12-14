@php use App\Enums\OrderStatus; @endphp
<x-layouts.app title="Dashboard Teknisi" heading="Dashboard Teknisi" meta="{{ $profile->workshop_name }}">
    <div class="bento-grid">
        <x-glass-card span="4" variant="sapphire">
            <h2 class="tile-title">Kapasitas</h2>
            <div class="row-between">
                <x-capacity-badge :active="$profile->active_orders_count" />
                <span class="muted">maksimal 2 order aktif</span>
            </div>
            <hr class="rule" />
            <div class="row-between">
                <div>
                    <strong>Status {{ auth()->user()->is_online ? 'Online' : 'Offline' }}</strong>
                    <div class="muted">Hanya teknisi online yang muncul di radar.</div>
                </div>
                <form method="POST" action="{{ route('teknisi.online') }}">
                    @csrf
                    <button type="submit" class="btn {{ auth()->user()->is_online ? 'btn--glass' : 'btn--primary' }} btn--sm">{{ auth()->user()->is_online ? 'Jadi Offline' : 'Jadi Online' }}</button>
                </form>
            </div>
        </x-glass-card>

        <x-glass-card span="8">
            <h2 class="tile-title">Verifikasi Mitra</h2>
            <p><span class="status-pill {{ $profile->verification_status->pillClass() }}">{{ $profile->verification_status->label() }}</span></p>
            @if ($profile->verification_note)<p class="muted">Catatan Admin: {{ $profile->verification_note }}</p>@endif
            @unless ($profile->isApproved())
                <p class="muted">Anda baru dapat online dan menerima order setelah dokumen workshop disetujui Admin.</p>
            @endunless
            <dl class="dl-grid">
                <div><dt>Workshop</dt><dd>{{ $profile->workshop_name }}</dd></div>
                <div><dt>Dokumen terunggah</dt><dd class="tabular">{{ $profile->documents->count() }} dari 3</dd></div>
            </dl>
            <a class="btn btn--glass btn--sm" href="{{ route('teknisi.profile.edit') }}">Kelola Profil dan Dokumen</a>
        </x-glass-card>

        <x-glass-card span="12" variant="tinted">
            <h2 class="section-title">Order Masuk</h2>
            @forelse ($incoming as $o)
                <div class="tech-row" x-data="countdown({{ max(0, (int) now()->diffInSeconds($o->expires_at, false)) }})">
                    <div class="row-between">
                        <div>
                            <strong>{{ $o->device_brand_model }}</strong> <code class="code-id">{{ $o->order_code }}</code>
                            <div class="muted">{{ $o->deviceCategory->damage_name }} - {{ $o->customer->name }} - {{ $o->distance_km }} km - {{ $o->handover_method->label() }}</div>
                        </div>
                        <span class="timer-pill tabular" x-text="label">--:--</span>
                    </div>
                    <div class="form-actions">
                        <form method="POST" action="{{ route('teknisi.orders.accept', $o) }}" class="inline-form">@csrf<button class="btn btn--primary btn--sm" type="submit">Terima Order</button></form>
                        <form method="POST" action="{{ route('teknisi.orders.reject', $o) }}" class="inline-form">@csrf<button class="btn btn--danger-soft btn--sm" type="submit">Tolak</button></form>
                        <a class="btn btn--glass btn--sm" href="{{ route('teknisi.orders.show', $o) }}">Lihat Detail</a>
                    </div>
                </div>
            @empty
                <p class="muted">Belum ada order masuk.</p>
            @endforelse
        </x-glass-card>

        <x-glass-card span="12">
            <h2 class="section-title">Order Aktif</h2>
            @include('partials.order-table', ['orders' => $active, 'showRoute' => 'teknisi.orders.show', 'party' => 'customer'])
        </x-glass-card>

        <x-glass-card span="12">
            <h2 class="section-title">Riwayat</h2>
            @include('partials.order-table', ['orders' => $history, 'showRoute' => 'teknisi.orders.show', 'party' => 'customer'])
        </x-glass-card>
    </div>
</x-layouts.app>
