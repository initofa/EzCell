@php use App\Enums\OrderStatus; @endphp
<x-layouts.app title="Pesanan" heading="Monitor Pesanan" meta="Aktor: Admin">
    <x-glass-card>
        <div class="form-actions">
            <a class="btn {{ $status ? 'btn--glass' : 'btn--primary' }} btn--sm" href="{{ route('admin.orders.index') }}">Semua</a>
            @foreach (OrderStatus::cases() as $s)
                <a class="btn {{ $status === $s ? 'btn--primary' : 'btn--glass' }} btn--sm" href="{{ route('admin.orders.index', ['status' => $s->value]) }}">{{ $s->label() }}</a>
            @endforeach
        </div>
        <div class="glass-table-wrap">
            <table class="glass-table">
                <thead><tr><th>Kode</th><th>Customer</th><th>Teknisi</th><th>Status</th><th class="num-right">Tagihan</th></tr></thead>
                <tbody>
                    @forelse ($orders as $o)
                        <tr>
                            <td><code class="code-id">{{ $o->order_code }}</code><br><span class="muted">{{ $o->deviceCategory->damage_name }}</span></td>
                            <td>{{ $o->customer->name }}</td>
                            <td>{{ $o->technician?->technicianProfile?->workshop_name ?? '-' }}</td>
                            <td><span class="status-pill {{ $o->status->pillClass() }}">{{ $o->status->label() }}</span></td>
                            <td class="num-right">{{ $o->payment ? \App\Support\Format::rupiah($o->payment->gross_amount) : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Tidak ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pager">{{ $orders->links() }}</div>
    </x-glass-card>
</x-layouts.app>
