<x-layouts.app title="Profil" heading="Profil dan Privasi" meta="Aktor: Customer">
    <div class="bento-grid">
        <x-glass-card span="7">
            <h2 class="section-title">Data Akun</h2>
            <form method="POST" action="{{ route('customer.profile.update') }}" class="stack-md">
                @csrf @method('PUT')
                <x-field name="name" label="Nama lengkap" :value="$user->name" required />
                <x-field name="phone" label="Nomor WhatsApp" type="tel" :value="$user->phone" required />
                <div class="field">
                    <label class="field__label" for="address">Alamat</label>
                    <textarea id="address" name="address" class="textarea" rows="2">{{ old('address', $user->address) }}</textarea>
                </div>
                <p class="muted">Email: {{ $user->email }}. Persetujuan UU PDP dicatat {{ $user->pdp_consent_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}.</p>
                <button class="btn btn--primary" type="submit">Simpan</button>
            </form>
        </x-glass-card>

        <x-glass-card variant="tinted" span="5">
            <h2 class="section-title">Hapus Akun (UU PDP)</h2>
            <p class="muted">Data pribadi (nama, email, telepon, alamat) akan dianonimkan. Riwayat transaksi tetap tersimpan tanpa identitas Anda. Tindakan ini tidak dapat dibatalkan.</p>
            <form method="POST" action="{{ route('customer.profile.destroy') }}" class="stack-md" onsubmit="return confirm('Hapus akun secara permanen?')">
                @csrf @method('DELETE')
                @if ($user->password !== null)
                    <div class="field">
                        <label class="field__label" for="del-pass">Konfirmasi kata sandi</label>
                        <input id="del-pass" class="input" type="password" name="password" required autocomplete="current-password" />
                        @error('password', 'deleteAccount')<span class="field__error">{{ $message }}</span>@enderror
                    </div>
                @else
                    <div class="field">
                        <label class="field__label" for="del-text">Ketik HAPUS untuk konfirmasi</label>
                        <input id="del-text" class="input" type="text" name="confirm_text" required />
                    </div>
                @endif
                <button class="btn btn--danger-soft" type="submit">Hapus Akun Saya</button>
            </form>
        </x-glass-card>
    </div>
</x-layouts.app>
