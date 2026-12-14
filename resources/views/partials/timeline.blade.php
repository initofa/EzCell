{{-- Riwayat audit: $logs (OrderStatusLog dengan actor ter-load) --}}
<ul class="ledger-list">
    @forelse ($logs as $log)
        <li class="ledger-row" style="align-items: flex-start;">
            <div>
                <strong>{{ $log->to_status->label() }}</strong>
                <div class="muted">{{ $log->note }}</div>
                <div class="muted">{{ $log->actor?->name ?? 'Sistem' }}</div>
            </div>
            <span class="muted tabular">{{ $log->created_at?->timezone(config('app.timezone'))->format('d/m H:i') }}</span>
        </li>
    @empty
        <li class="ledger-row"><span class="muted">Belum ada riwayat.</span></li>
    @endforelse
</ul>
