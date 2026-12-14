<x-layouts.app title="Radar Teknisi" heading="Radar Teknisi Terdekat" meta="{{ $order->order_code }}">
    <div x-data="radar({ lat: {{ $order->pickup_lat }}, lng: {{ $order->pickup_lng }}, method: '{{ $order->handover_method->value }}' })" class="bento-grid">
        <x-glass-card span="7">
            <div class="row-between">
                <h2 class="section-title">Kandidat dalam radius {{ config('ezcell.max_radius_km') }} km</h2>
                <button type="button" class="btn btn--glass btn--sm" @click="refresh()" :disabled="loading"><span x-text="loading ? 'Memuat...' : 'Segarkan'">Segarkan</span></button>
            </div>
            <p class="muted">Hanya teknisi terverifikasi yang sedang online dengan slot aktif kurang dari 2.</p>
            <div class="alert alert--danger" x-show="error" x-text="error" role="alert"></div>

            <template x-if="items.length === 0 && !loading">
                <p class="muted">Belum ada teknisi tersedia di sekitar lokasi Anda. Coba segarkan beberapa saat lagi.</p>
            </template>

            <div>
                <template x-for="t in items" :key="t.id">
                    <div class="tech-row">
                        <div class="row-between">
                            <div>
                                <strong x-text="t.workshop_name"></strong>
                                <div class="muted" x-text="t.owner_name + ' - ' + t.workshop_address"></div>
                            </div>
                            <span class="status-pill status-pill--info tabular" x-text="km(t.distance_km)"></span>
                        </div>
                        <div class="row-wrap">
                            <span class="muted tabular" x-text="t.rating ? ('Rating ' + t.rating + ' (' + t.review_count + ' ulasan)') : 'Belum ada ulasan'"></span>
                            <span class="muted tabular" x-text="'Slot ' + t.active_orders_count + '/' + t.max_orders"></span>
                            <span class="muted tabular" x-text="'Ongkir ' + rupiah(t.delivery_fee)"></span>
                        </div>
                        <form method="POST" action="{{ route('customer.orders.select-technician', $order) }}">
                            @csrf
                            <input type="hidden" name="technician_id" :value="t.id" />
                            <button type="submit" class="btn btn--primary btn--sm">Pilih Teknisi Ini</button>
                        </form>
                    </div>
                </template>
            </div>
        </x-glass-card>

        <x-glass-card span="5">
            <h2 class="section-title">Peta Sekitar</h2>
            <div class="map-canvas map-canvas--tall" x-ref="map" role="application" aria-label="Peta teknisi terdekat"></div>
            <dl class="dl-grid">
                <div><dt>Perangkat</dt><dd>{{ $order->device_brand_model }}</dd></div>
                <div><dt>Kerusakan</dt><dd>{{ $order->deviceCategory->damage_name }}</dd></div>
                <div><dt>Metode</dt><dd>{{ $order->handover_method->label() }}</dd></div>
                <div><dt>Batas respons</dt><dd class="tabular">{{ config('ezcell.response_timeout_minutes') }} menit</dd></div>
            </dl>
            <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
                @csrf
                <button type="submit" class="btn btn--danger-soft btn--sm">Batalkan Pesanan</button>
            </form>
        </x-glass-card>
    </div>
</x-layouts.app>
