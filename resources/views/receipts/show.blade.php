<x-layouts.app title="E-Receipt {{ $order->order_code }}" heading="E-Receipt" meta="{{ $order->order_code }}">
    <x-slot:actions><button type="button" class="btn btn--glass btn--sm" onclick="window.print()">Cetak</button></x-slot:actions>
    <x-glass-card class="receipt">
        <div class="row-between">
            <div><h2 class="section-title">Bukti Pembayaran</h2><code class="code-id receipt-code">{{ $order->order_code }}</code></div>
            <span class="status-pill status-pill--success">Lunas</span>
        </div>
        <dl class="dl-grid">
            <div><dt>Customer</dt><dd>{{ $order->customer->name }}</dd></div>
            <div><dt>Teknisi</dt><dd>{{ $order->technician?->technicianProfile?->workshop_name }}</dd></div>
            <div><dt>Perangkat</dt><dd>{{ $order->device_brand_model }}</dd></div>
            <div><dt>Layanan</dt><dd>{{ $order->deviceCategory->damage_name }}</dd></div>
            <div><dt>Dibayar</dt><dd class="tabular">{{ $order->payment->paid_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</dd></div>
            <div><dt>Metode</dt><dd>{{ $order->payment->payment_type ?? 'Midtrans' }}</dd></div>
        </dl>
        @include('partials.breakdown', ['estimation' => $order->estimation, 'deliveryFee' => $order->delivery_fee])
        <p class="muted">Ref. Midtrans: <code class="code-id">{{ $order->payment->midtrans_order_id }}</code></p>
        @if ($order->warranty)
            <a class="btn btn--glass no-print" href="{{ route('warranty.show', $order) }}">Lihat Sertifikat Garansi</a>
        @endif
    </x-glass-card>
</x-layouts.app>
