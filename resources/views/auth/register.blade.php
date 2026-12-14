<x-layouts.app title="Daftar Customer" heading="Buat Akun Customer" meta="Aktor: Publik">
    <div class="bento-grid">
        <x-glass-card span="7">
            <a class="btn btn--glass btn--block" href="{{ route('google.redirect') }}">
                <x-google-icon />
                <span>Daftar dengan Google (khusus Customer)</span>
            </a>
            <hr class="rule" />
            <form method="POST" action="{{ route('register.store') }}" class="stack-md">
                @csrf
                <x-field name="name" label="Nama lengkap" required autocomplete="name" />
                <div class="bento-sub-2">
                    <x-field name="email" label="Alamat email" type="email" required autocomplete="email" />
                    <x-field name="phone" label="Nomor WhatsApp" type="tel" required autocomplete="tel" />
                </div>
                <div class="bento-sub-2">
                    <x-field name="password" label="Kata sandi" type="password" required autocomplete="new-password" hint="Minimal 8 karakter." />
                    <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" required autocomplete="new-password" />
                </div>
                <x-pdp-consent />
                <button type="submit" class="btn btn--primary btn--block">Buat Akun Customer</button>
            </form>
        </x-glass-card>
        <x-glass-card variant="tinted" span="5">
            <h2 class="tile-title">Ingin menjadi mitra?</h2>
            <p class="muted">Teknisi mendaftar lewat formulir khusus dan mengunggah dokumen verifikasi workshop.</p>
            <a class="btn btn--glass" href="{{ route('register.technician') }}">Daftar Mitra Teknisi</a>
            <p class="muted">Sudah punya akun? <a class="link-strong" href="{{ route('login') }}">Masuk</a></p>
        </x-glass-card>
    </div>
</x-layouts.app>
