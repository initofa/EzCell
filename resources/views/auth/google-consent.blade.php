<x-layouts.app title="Persetujuan Data" heading="Satu langkah lagi" meta="Pendaftaran dengan Google">
    <x-glass-card>
        <p class="lead">Halo {{ $pending['name'] }}. Lengkapi nomor telepon dan setujui pemrosesan data pribadi untuk menyelesaikan pendaftaran.</p>
        <form method="POST" action="{{ route('google.complete') }}" class="stack-md">
            @csrf
            <x-field name="phone" label="Nomor WhatsApp" type="tel" required />
            <x-pdp-consent />
            <button type="submit" class="btn btn--primary">Selesaikan Pendaftaran</button>
        </form>
    </x-glass-card>
</x-layouts.app>
