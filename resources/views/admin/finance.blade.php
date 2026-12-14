<x-layouts.app title="Keuangan" heading="Laporan KPI dan Komisi" meta="Aktor: Admin">
    <div class="bento-grid">
        <x-glass-card span="4"><h2 class="tile-title">GMV</h2><div class="kpi-value tabular">@rupiah($kpis['gmv'])</div></x-glass-card>
        <x-glass-card span="4" variant="sapphire"><h2 class="tile-title">Komisi Platform</h2><div class="kpi-value tabular">@rupiah($kpis['commission'])</div></x-glass-card>
        <x-glass-card span="4"><h2 class="tile-title">Dibayarkan ke Teknisi</h2><div class="kpi-value tabular">@rupiah($kpis['technician_payout'])</div></x-glass-card>

        <x-glass-card span="12">
            <h2 class="section-title">Rekap Bulanan</h2>
            <div class="glass-table-wrap">
                <table class="glass-table">
                    <thead><tr><th>Bulan</th><th class="num-right">Transaksi</th><th class="num-right">GMV</th><th class="num-right">Komisi</th><th class="num-right">Teknisi</th></tr></thead>
                    <tbody>
                        @forelse ($monthly as $m)
                            <tr><td class="tabular">{{ $m['month'] }}</td><td class="num-right">{{ $m['transactions'] }}</td><td class="num-right">@rupiah($m['gmv'])</td><td class="num-right">@rupiah($m['commission'])</td><td class="num-right">@rupiah($m['payout'])</td></tr>
                        @empty
                            <tr><td colspan="5" class="muted">Belum ada transaksi lunas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-glass-card>

        <x-glass-card span="12">
            <h2 class="section-title">Transaksi Terbaru</h2>
            <div class="glass-table-wrap">
                <table class="glass-table">
                    <thead><tr><th>Dibayar</th><th>Pesanan</th><th>Teknisi</th><th class="num-right">Tagihan</th><th class="num-right">Komisi</th></tr></thead>
                    <tbody>
                        @forelse ($payments as $p)
                            <tr>
                                <td class="tabular">{{ $p->paid_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td><code class="code-id">{{ $p->order->order_code }}</code></td>
                                <td>{{ $p->order->technician?->name }}</td>
                                <td class="num-right">@rupiah($p->gross_amount)</td>
                                <td class="num-right">@rupiah($p->platform_fee)</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted">Belum ada transaksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-glass-card>
    </div>
</x-layouts.app>
