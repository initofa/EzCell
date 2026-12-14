<x-layouts.app title="Komplain" heading="Pusat Komplain" meta="Aktor: Admin">
    <div class="bento-grid">
        @forelse ($complaints as $c)
            <x-glass-card span="12">
                <div class="row-between">
                    <div><code class="code-id">{{ $c->order->order_code }}</code> <span class="muted">dilaporkan {{ $c->reporter->name }}</span></div>
                    <span class="status-pill {{ $c->status->pillClass() }}">{{ $c->status->label() }}</span>
                </div>
                <p>{{ $c->description }}</p>
                @if ($c->resolution_note)<p class="muted">Tanggapan ({{ $c->resolver?->name }}): {{ $c->resolution_note }}</p>@endif
                <form method="POST" action="{{ route('admin.complaints.update', $c) }}" class="stack-sm">
                    @csrf @method('PUT')
                    <div class="bento-sub-2">
                        <div class="field"><label class="field__label" for="s{{ $c->id }}">Status</label>
                            <select id="s{{ $c->id }}" name="status" class="select">
                                <option value="in_review">Sedang ditinjau</option><option value="resolved">Selesai</option><option value="rejected">Ditolak</option>
                            </select></div>
                        <div class="field"><label class="field__label" for="r{{ $c->id }}">Catatan penyelesaian</label><input id="r{{ $c->id }}" class="input" name="resolution_note" /></div>
                    </div>
                    <div><button class="btn btn--glass btn--sm" type="submit">Perbarui</button></div>
                </form>
            </x-glass-card>
        @empty
            <x-glass-card span="12"><p class="muted">Belum ada komplain.</p></x-glass-card>
        @endforelse
    </div>
</x-layouts.app>
