<x-layouts.app title="Masuk" heading="Masuk ke EzCell" meta="Aktor: Publik">
    <div class="bento-grid">
        <x-glass-card span="7">
            <form method="POST" action="{{ route('login') }}" class="stack-md">
                @csrf
                <x-field name="email" label="Alamat email" type="email" required autocomplete="email" autofocus />
                <x-field name="password" label="Kata sandi" type="password" required autocomplete="current-password" />
                <label class="check-row"><input type="checkbox" name="remember" value="1" /><span class="muted">Ingat saya di perangkat ini</span></label>
                <button type="submit" class="btn btn--primary btn--block">Masuk</button>
            </form>

            <hr class="rule" />

            <div class="stack-sm">
                <a class="btn btn--glass btn--block" href="{{ route('google.redirect') }}">
                    <x-google-icon />
                    <span>Lanjutkan dengan Google (khusus Customer)</span>
                </a>
                <p class="muted">Belum punya akun? <a class="link-strong" href="{{ route('register') }}">Daftar sebagai Customer</a> atau <a class="link-strong" href="{{ route('register.technician') }}">daftar mitra teknisi</a>.</p>
            </div>
        </x-glass-card>

        <x-glass-card variant="tinted" span="5">
            <h2 class="tile-title">Kebijakan Akses dan Privasi</h2>
            <ul class="ledger-list">
                <li class="ledger-row"><div><strong>Login Google hanya Customer</strong><br><span class="muted">Mitra Teknisi wajib daftar via formulir karena mengunggah dokumen verifikasi.</span></div></li>
                <li class="ledger-row"><div><strong>Hak penghapusan data</strong><br><span class="muted">Akun dapat dianonimkan kapan saja tanpa merusak catatan keuangan.</span></div></li>
            </ul>
        </x-glass-card>
    </div>
</x-layouts.app>
