<x-layouts.app title="Ringkasan Admin" heading="Pusat Admin" meta="Aktor: Admin">
    <div class="bento-grid">
        <x-glass-card span="3"><h2 class="tile-title">Total Order</h2><div class="kpi-value tabular">{{ number_format($kpis['total_orders'], 0, ',', '.') }}</div><p class="muted tabular">{{ $kpis['active_orders'] }} aktif, {{ $kpis['completed_orders'] }} selesai</p></x-glass-card>
        <x-glass-card span="3"><h2 class="tile-title">GMV</h2><div class="kpi-value tabular">@rupiah($kpis['gmv'])</div><p class="muted">Total tagihan lunas</p></x-glass-card>
        <x-glass-card span="3" variant="sapphire"><h2 class="tile-title">Komisi Platform</h2><div class="kpi-value tabular">@rupiah($kpis['commission'])</div><p class="muted">10% jasa + biaya layanan</p></x-glass-card>
        <x-glass-card span="3"><h2 class="tile-title">Komplain Terbuka</h2><div class="kpi-value tabular">{{ $kpis['open_complaints'] }}</div><a class="link-strong" href="{{ route('admin.complaints.index') }}">Tangani</a></x-glass-card>

        <x-glass-card span="6">
            <h2 class="section-title">Verifikasi Mitra Menunggu</h2>
            @forelse ($pendingTechnicians as $p)
                <div class="tech-row">
                    <div class="row-between">
                        <div><strong>{{ $p->workshop_name }}</strong><div class="muted">{{ $p->user->name }}</div></div>
                        <a class="btn btn--primary btn--sm" href="{{ route('admin.technicians.show', $p) }}">Tinjau Dokumen</a>
                    </div>
                </div>
            @empty
                <p class="muted">Tidak ada pendaftaran yang menunggu.</p>
            @endforelse
        </x-glass-card>

        <x-glass-card span="6">
            <h2 class="section-title">Monitor Kuota Teknisi</h2>
            @forelse ($capacity as $p)
                <div class="tech-row">
                    <div class="row-between">
                        <div><strong>{{ $p->workshop_name }}</strong><div class="muted">{{ $p->user->is_online ? 'Online' : 'Offline' }}</div></div>
                        <x-capacity-badge :active="$p->active_orders_count" />
                    </div>
                </div>
            @empty
                <p class="muted">Belum ada mitra terverifikasi.</p>
            @endforelse
        </x-glass-card>
    </div>
</x-layouts.app>
