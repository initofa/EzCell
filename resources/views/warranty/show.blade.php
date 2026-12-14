<x-layouts.app title="Garansi {{ $order->warranty->warranty_code }}" heading="Sertifikat Garansi Digital" meta="{{ $order->order_code }}">
    <x-slot:actions><button type="button" class="btn btn--glass btn--sm" onclick="window.print()">Cetak</button></x-slot:actions>
    <x-glass-card variant="sapphire" class="receipt">
        <h2 class="section-title">Garansi Servis {{ $order->warranty->warranty_days }} Hari</h2>
        <code class="code-id receipt-code">{{ $order->warranty->warranty_code }}</code>
        <dl class="dl-grid">
            <div><dt>Pemilik</dt><dd>{{ $order->customer->name }}</dd></div>
            <div><dt>Perangkat</dt><dd>{{ $order->device_brand_model }}</dd></div>
            <div><dt>Layanan</dt><dd>{{ $order->deviceCategory->damage_name }}</dd></div>
            <div><dt>Teknisi</dt><dd>{{ $order->technician?->technicianProfile?->workshop_name }}</dd></div>
            <div><dt>Berlaku sampai</dt><dd class="tabular">{{ $order->warranty->valid_until->format('d/m/Y') }}</dd></div>
            <div><dt>Status</dt><dd>{{ $order->warranty->isActive() ? 'Aktif' : 'Kedaluwarsa' }}</dd></div>
        </dl>
        <p class="muted">Garansi mencakup pekerjaan perbaikan yang tercatat pada pesanan ini. Jika terjadi kendala, ajukan komplain dari halaman pesanan.</p>
    </x-glass-card>
</x-layouts.app>
