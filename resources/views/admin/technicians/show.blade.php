<x-layouts.app title="{{ $profile->workshop_name }}" heading="{{ $profile->workshop_name }}" meta="Verifikasi mitra">
    <div class="bento-grid">
        <x-glass-card span="6">
            <h2 class="section-title">Profil</h2>
            <dl class="dl-grid">
                <div><dt>Pemilik</dt><dd>{{ $profile->user->name }}</dd></div>
                <div><dt>Email</dt><dd>{{ $profile->user->email }}</dd></div>
                <div><dt>Telepon</dt><dd>{{ $profile->user->phone }}</dd></div>
                <div><dt>Koordinat</dt><dd class="tabular">{{ $profile->user->latitude }}, {{ $profile->user->longitude }}</dd></div>
            </dl>
            <p class="muted">{{ $profile->workshop_address }}</p>
            <p><span class="status-pill {{ $profile->verification_status->pillClass() }}">{{ $profile->verification_status->label() }}</span></p>
            @if ($profile->verification_note)<p class="muted">Catatan: {{ $profile->verification_note }}</p>@endif
            @if ($profile->verifier)<p class="muted">Diputuskan oleh {{ $profile->verifier->name }}.</p>@endif
        </x-glass-card>

        <x-glass-card span="6">
            <h2 class="section-title">Dokumen (privat)</h2>
            <ul class="ledger-list">
                @forelse ($profile->documents as $d)
                    <li class="ledger-row"><span>{{ $d->type->label() }}</span><a class="link-strong" href="{{ route('files.document', $d) }}" target="_blank" rel="noopener">Buka</a></li>
                @empty
                    <li class="ledger-row"><span class="muted">Tidak ada dokumen.</span></li>
                @endforelse
            </ul>
        </x-glass-card>

        <x-glass-card span="12" variant="tinted">
            <h2 class="section-title">Keputusan</h2>
            <form method="POST" class="stack-md">
                @csrf
                <div class="field">
                    <label class="field__label" for="note">Catatan (wajib jika menolak)</label>
                    <textarea id="note" name="verification_note" class="textarea" rows="2">{{ old('verification_note') }}</textarea>
                </div>
                <div class="form-actions">
                    <button class="btn btn--primary" type="submit" formaction="{{ route('admin.technicians.approve', $profile) }}">Setujui Mitra</button>
                    <button class="btn btn--danger-soft" type="submit" formaction="{{ route('admin.technicians.reject', $profile) }}">Tolak</button>
                </div>
            </form>
        </x-glass-card>
    </div>
</x-layouts.app>
