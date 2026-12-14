<x-layouts.app title="Pesanan Saya" heading="Pesanan Saya" meta="Aktor: Customer">
    <x-slot:actions><a class="btn btn--primary btn--sm" href="{{ route('customer.orders.create') }}">Pesan Servis Baru</a></x-slot:actions>

    <div class="bento-grid">
        <x-glass-card span="12">
            <h2 class="section-title">Pesanan Aktif</h2>
            @include('partials.order-table', ['orders' => $activeOrders, 'showRoute' => 'customer.orders.show', 'party' => 'technician'])
        </x-glass-card>

        <x-glass-card span="12">
            <h2 class="section-title">Riwayat</h2>
            @include('partials.order-table', ['orders' => $historyOrders, 'showRoute' => 'customer.orders.show', 'party' => 'technician'])
        </x-glass-card>
    </div>
</x-layouts.app>
