@php
    $default = config('ezcell.map_default');
    $lat = old('pickup_lat', auth()->user()->latitude ?? $default['lat']);
    $lng = old('pickup_lng', auth()->user()->longitude ?? $default['lng']);
    $grouped = $categories->groupBy('device_type');
@endphp
<x-layouts.app title="Pesan Servis" heading="Form Booking Servis" meta="Aktor: Customer">
    <form method="POST" action="{{ route('customer.orders.store') }}" enctype="multipart/form-data"
          x-data="{ type: @js(old('device_type', $grouped->keys()->first() ?? 'HP')), method: @js(old('handover_method', 'pickup_delivery')) }">
        @csrf
        <div class="bento-grid">
            <x-glass-card span="6">
                <h2 class="section-title">Perangkat dan Keluhan</h2>
                <div class="stack-md">
                    <div class="field">
                        <span class="field__label">Jenis perangkat</span>
                        <div class="segmented segmented--full" role="group">
                            @foreach ($grouped->keys() as $type)
                                <button type="button" class="segmented__btn" :class="{ 'is-active': type === '{{ $type }}' }" @click="type = '{{ $type }}'">{{ $type }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="field">
                        <label class="field__label" for="f-device_category_id">Jenis kerusakan</label>
                        <select id="f-device_category_id" name="device_category_id" class="select" required>
                            @foreach ($grouped as $type => $items)
                                <optgroup label="{{ $type }}" x-show="type === '{{ $type }}'" :disabled="type !== '{{ $type }}'">
                                    @foreach ($items as $c)
                                        <option value="{{ $c->id }}" @selected(old('device_category_id') == $c->id)>{{ $c->damage_name }} (mulai @rupiah($c->estimated_base_price))</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <x-field name="device_brand_model" label="Merek dan model" required />

                    <div class="field">
                        <label class="field__label" for="f-complaint_description">Deskripsi keluhan</label>
                        <textarea id="f-complaint_description" name="complaint_description" class="textarea" rows="4" required minlength="10">{{ old('complaint_description') }}</textarea>
                    </div>

                    <x-field name="problem_photo" label="Foto kerusakan (opsional)" type="file" accept=".jpg,.jpeg,.png,.webp" hint="JPG, PNG, atau WebP, maksimal 2 MB (dikompresi otomatis). Disimpan privat." />
                </div>
            </x-glass-card>

            <x-glass-card span="6" x-data="pinMap({ lat: {{ $lat }}, lng: {{ $lng }}, address: @js(old('pickup_address', $defaultAddress ?? '')) })">
                <h2 class="section-title">Lokasi dan Metode</h2>
                <div class="stack-md">
                    <div class="field">
                        <span class="field__label">Metode serah terima</span>
                        <div class="segmented segmented--full" role="group">
                            <button type="button" class="segmented__btn" :class="{ 'is-active': method === 'pickup_delivery' }" @click="method = 'pickup_delivery'">Pickup &amp; Delivery</button>
                            <button type="button" class="segmented__btn" :class="{ 'is-active': method === 'drop_off' }" @click="method = 'drop_off'">Drop-off</button>
                        </div>
                        <input type="hidden" name="handover_method" :value="method" />
                        <span class="muted" x-text="method === 'drop_off' ? 'Anda mengantar perangkat ke workshop. Ongkir Rp0.' : 'Teknisi menjemput dan mengantar kembali. Ongkir dihitung dari jarak setelah Anda memilih teknisi.'"></span>
                    </div>

                    <div class="map-canvas" x-ref="map" role="application" aria-label="Peta pin lokasi"></div>
                    <div class="form-actions">
                        <button type="button" class="btn btn--glass btn--sm" @click="locateMe()">Gunakan lokasi saya</button>
                        <code class="code-id tabular" x-text="lat + ', ' + lng"></code>
                    </div>
                    <input type="hidden" name="pickup_lat" :value="lat" />
                    <input type="hidden" name="pickup_lng" :value="lng" />

                    <div class="field">
                        <label class="field__label" for="f-pickup_address">Alamat (terisi otomatis dari pin, boleh diedit)</label>
                        <textarea id="f-pickup_address" name="pickup_address" class="textarea" rows="2" required x-model="address"></textarea>
                        <span class="muted" x-show="busy">Mencari alamat...</span>
                    </div>
                </div>
            </x-glass-card>

            <x-glass-card span="12">
                <div class="row-between">
                    <p class="muted">Langkah berikutnya: pilih teknisi dari radar. Tidak ada biaya sebelum Anda menyetujui estimasi.</p>
                    <button type="submit" class="btn btn--primary">Lanjut ke Radar Teknisi</button>
                </div>
            </x-glass-card>
        </div>
    </form>
</x-layouts.app>
