{{-- $orders, $showRoute (nama route detail), $party ('technician'|'customer') --}}
<div class="glass-table-wrap">
    <table class="glass-table">
        <thead>
            <tr><th>Kode</th><th>Perangkat</th><th>{{ $party === 'customer' ? 'Customer' : 'Teknisi' }}</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td><code class="code-id">{{ $o->order_code }}</code></td>
                    <td>{{ $o->device_brand_model }}<br><span class="muted">{{ $o->deviceCategory->damage_name }}</span></td>
                    <td>
                        @if ($party === 'customer')
                            {{ $o->customer->name }}
                        @else
                            {{ $o->technician?->technicianProfile?->workshop_name ?? 'Belum memilih teknisi' }}
                        @endif
                    </td>
                    <td><span class="status-pill {{ $o->status->pillClass() }}">{{ $o->status->label() }}</span></td>
                    <td class="num-right"><a class="btn btn--glass btn--sm" href="{{ route($showRoute, $o) }}">
                        {{ $o->isAwaitingTechnician() && $party === 'technician' ? 'Lihat' : ($o->isAwaitingTechnician() ? 'Pilih teknisi' : 'Detail') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Belum ada pesanan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
