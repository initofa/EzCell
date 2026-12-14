@php $default = config('ezcell.map_default'); @endphp
<x-layouts.app title="Profil Workshop" heading="Profil Workshop" meta="Aktor: Teknisi">
    <form method="POST" action="{{ route('teknisi.profile.update') }}" enctype="multipart/form-data"
          x-data="pinMap({ lat: {{ old('latitude', $user->latitude ?? $default['lat']) }}, lng: {{ old('longitude', $user->longitude ?? $default['lng']) }}, address: @js(old('workshop_address', $profile->workshop_address)) })">
        @csrf @method('PUT')
        <div class="bento-grid">
            <x-glass-card span="6">
                <h2 class="section-title">Data Workshop</h2>
                <div class="stack-md">
                    <x-field name="workshop_name" label="Nama workshop" :value="$profile->workshop_name" required />
                    <x-field name="phone" label="Nomor WhatsApp" type="tel" :value="$user->phone" required />
                    <div class="field">
                        <label class="field__label" for="f-workshop_address">Alamat workshop</label>
                        <textarea id="f-workshop_address" name="workshop_address" class="textarea" rows="2" required x-model="address"></textarea>
                    </div>
                    <p>Status verifikasi: <span class="status-pill {{ $profile->verification_status->pillClass() }}">{{ $profile->verification_status->label() }}</span></p>
                    @if ($profile->verification_note)<p class="muted">Catatan Admin: {{ $profile->verification_note }}</p>@endif
                </div>
            </x-glass-card>

            <x-glass-card span="6">
                <h2 class="section-title">Titik Lokasi</h2>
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
                <ul class="ledger-list">
                    @foreach (\App\Enums\DocumentType::cases() as $type)
                        @php $doc = $profile->documents->firstWhere('type', $type); @endphp
                        <li class="ledger-row">
                            <span>{{ $type->label() }}</span>
                            @if ($doc) <a class="link-strong" href="{{ route('files.document', $doc) }}" target="_blank" rel="noopener">Lihat dokumen</a>
                            @else <span class="muted">Belum diunggah</span> @endif
                        </li>
                    @endforeach
                </ul>
                <p class="muted">Unggah ulang hanya jika ingin mengganti. Maksimal 1,2 MB per berkas (gambar dikompresi otomatis). Dokumen yang diganti setelah penolakan akan diajukan verifikasi ulang.</p>
                <div class="bento-sub-3">
                    <x-field name="doc_ktp" label="Ganti KTP" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" />
                    <x-field name="doc_sertifikat" label="Ganti sertifikat" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" />
                    <x-field name="doc_foto_workshop" label="Ganti foto workshop" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" />
                </div>
                <button class="btn btn--primary" type="submit">Simpan Perubahan</button>
            </x-glass-card>
        </div>
    </form>

    <div class="bento-grid" style="margin-top: var(--space-md);">
        <x-glass-card span="12" variant="tinted">
            <h2 class="section-title">Hapus Akun (UU PDP)</h2>
            <p class="muted">Data pribadi dan dokumen akan dihapus atau dianonimkan. Riwayat transaksi tetap ada tanpa identitas Anda. Tidak dapat dibatalkan.</p>
            <form method="POST" action="{{ route('teknisi.profile.destroy') }}" class="form-actions" onsubmit="return confirm('Hapus akun mitra secara permanen?')">
                @csrf @method('DELETE')
                <input class="input" type="password" name="password" placeholder="Kata sandi" required autocomplete="current-password" aria-label="Konfirmasi kata sandi" />
                <button class="btn btn--danger-soft" type="submit">Hapus Akun</button>
            </form>
            @error('password', 'deleteAccount')<span class="field__error">{{ $message }}</span>@enderror
        </x-glass-card>
    </div>
</x-layouts.app>
