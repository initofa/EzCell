<x-layouts.app title="Master Kerusakan" heading="Master Kategori Kerusakan" meta="Aktor: Admin">
    <div class="bento-grid">
        <x-glass-card span="12">
            <h2 class="section-title">Tambah Kategori</h2>
            <form method="POST" action="{{ route('admin.master.store') }}" class="stack-md">
                @csrf
                <div class="bento-sub-3">
                    <div class="field"><label class="field__label" for="n-type">Perangkat</label>
                        <select id="n-type" name="device_type" class="select"><option>HP</option><option>Laptop</option></select></div>
                    <x-field name="damage_name" label="Nama kerusakan" required />
                    <x-field name="estimated_base_price" label="Estimasi harga dasar (Rp)" type="number" min="0" step="1" required />
                </div>
                <x-field name="description" label="Deskripsi" />
                <input type="hidden" name="is_active" value="1" />
                <div><button class="btn btn--primary" type="submit">Tambah</button></div>
            </form>
        </x-glass-card>

        <x-glass-card span="12">
            <h2 class="section-title">Daftar Kategori</h2>
            @foreach ($categories as $c)
                <form method="POST" action="{{ route('admin.master.update', $c) }}" class="tech-row">
                    @csrf @method('PUT')
                    <div class="bento-sub-3">
                        <div class="field"><label class="field__label" for="t{{ $c->id }}">Perangkat</label>
                            <select id="t{{ $c->id }}" name="device_type" class="select"><option @selected($c->device_type === 'HP')>HP</option><option @selected($c->device_type === 'Laptop')>Laptop</option></select></div>
                        <div class="field"><label class="field__label" for="d{{ $c->id }}">Kerusakan</label><input id="d{{ $c->id }}" class="input" name="damage_name" value="{{ $c->damage_name }}" required /></div>
                        <div class="field"><label class="field__label" for="p{{ $c->id }}">Harga dasar (Rp)</label><input id="p{{ $c->id }}" class="input tabular" type="number" min="0" name="estimated_base_price" value="{{ $c->estimated_base_price }}" required /></div>
                    </div>
                    <input type="hidden" name="description" value="{{ $c->description }}" />
                    <div class="form-actions">
                        <label class="check-row"><input type="checkbox" name="is_active" value="1" @checked($c->is_active) /><span class="muted">Aktif</span></label>
                        <span class="muted tabular">{{ $c->orders_count }} pesanan</span>
                        <button class="btn btn--glass btn--sm" type="submit">Simpan</button>
                        <button class="btn btn--danger-soft btn--sm" type="submit" form="del-{{ $c->id }}">Hapus</button>
                    </div>
                </form>
                <form id="del-{{ $c->id }}" method="POST" action="{{ route('admin.master.destroy', $c) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')</form>
            @endforeach
        </x-glass-card>
    </div>
</x-layouts.app>
