<x-layouts.app title="Teknisi" heading="Mitra Teknisi" meta="Aktor: Admin">
    <x-glass-card>
        <div class="glass-table-wrap">
            <table class="glass-table">
                <thead><tr><th>Workshop</th><th>Pemilik</th><th>Verifikasi</th><th>Status</th><th>Kuota</th><th></th></tr></thead>
                <tbody>
                    @forelse ($profiles as $p)
                        <tr>
                            <td>{{ $p->workshop_name }}</td>
                            <td>{{ $p->user->name }}<br><span class="muted">{{ $p->user->email }}</span></td>
                            <td><span class="status-pill {{ $p->verification_status->pillClass() }}">{{ $p->verification_status->label() }}</span></td>
                            <td>{{ $p->user->is_online ? 'Online' : 'Offline' }}</td>
                            <td><x-capacity-badge :active="$p->active_orders_count" /></td>
                            <td class="num-right"><a class="btn btn--glass btn--sm" href="{{ route('admin.technicians.show', $p) }}">Tinjau</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada mitra.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-glass-card>
</x-layouts.app>
