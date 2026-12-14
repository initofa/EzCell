@php($default = config('ezcell.map_default'))
<x-layouts.app title="Daftar Mitra Teknisi" heading="Daftar Mitra Teknisi" meta="Aktor: Publik">
    <form method="POST" action="{{ route('register.technician.store') }}" enctype="multipart/form-data"
          x-data="pinMap({ lat: {{ old('latitude', $default['lat']) }}, lng: {{ old('longitude', $default['lng']) }}, address: @js(old('workshop_address', '')) })">
        @csrf
        <div class="bento-grid">
            <x-glass-card span="6">
                <h2 class="section-title">Akun Mitra</h2>
                <div class="stack-md">
                    <x-field name="name" label="Nama pemilik" required autocomplete="name" />
                    <div class="bento-sub-2">
                        <x-field name="email" label="Alamat email" type="email" required autocomplete="email" />
                        <x-field name="phone" label="Nomor WhatsApp" type="tel" required autocomplete="tel" />
                    </div>
                    <div class="bento-sub-2">
                        <x-field name="password" label="Kata sandi" type="password" required autocomplete="new-password" hint="Minimal 8 karakter." />
                        <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" required autocomplete="new-password" />
                    </div>
                    <x-field name="workshop_name" label="Nama workshop" required />

                    <div class="field">
                        <label class="field__label" for="f-workshop_address">Alamat workshop</label>
                        <textarea id="f-workshop_address" name="workshop_address" class="textarea" rows="2" required x-model="address">{{ old('workshop_address') }}</textarea>
                        <span class="muted" x-show="busy">Mencari alamat dari pin...</span>
                    </div>
                </div>
            </x-glass-card>

            <x-glass-card span="6">
                <h2 class="section-title">Lokasi Workshop</h2>
                <p class="muted">Geser pin ke lokasi workshop. Titik ini dipakai untuk radar jarak 15 km.</p>
                <div class="map-canvas" x-ref="map" role="application" aria-label="Peta lokasi workshop"></div>
                <div class="form-actions">
                    <button type="button" class="btn btn--glass btn--sm" @click="locateMe()">Gunakan lokasi saya</button>
                    <code class="code-id tabular" x-text="lat + ', ' + lng"></code>
                </div>
                <input type="hidden" name="latitude" :value="lat" />
                <input type="hidden" name="longitude" :value="lng" />
            </x-glass-card>

            <x-glass-card span="12">
                <h2 class="section-title">Dokumen Verifikasi</h2>
                <p class="muted">Disimpan di penyimpanan privat dan hanya dapat dilihat Admin. Format JPG, PNG, WebP, atau PDF, maksimal 1,2 MB per berkas (gambar dikompresi otomatis).</p>
                <div class="bento-sub-3">
                    <x-field name="doc_ktp" label="Foto KTP" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf" />
                    <x-field name="doc_sertifikat" label="Sertifikat keahlian" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf" />
                    <x-field name="doc_foto_workshop" label="Foto workshop" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf" />
                </div>
                <hr class="rule" />
                <x-pdp-consent />
                <button type="submit" class="btn btn--primary">Ajukan Pendaftaran Mitra</button>
                <p class="muted">Login Google tidak tersedia untuk mitra teknisi. Sudah punya akun? <a class="link-strong" href="{{ route('login') }}">Masuk</a></p>
            </x-glass-card>
        </div>
    </form>
</x-layouts.app>
