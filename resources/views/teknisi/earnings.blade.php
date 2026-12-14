<x-layouts.app title="Pendapatan" heading="Pendapatan Teknisi" meta="Aktor: Teknisi">
    <div class="bento-grid">
        <x-glass-card span="6" variant="sapphire">
            <h2 class="tile-title">Total pendapatan bersih</h2>
            <div class="price-hero tabular">@rupiah($totalEarning)</div>
            <p class="muted">90% jasa + suku cadang + ongkir, setelah komisi platform (K1).</p>
        </x-glass-card>
        <x-glass-card span="6">
            <h2 class="tile-title">Total transaksi lunas</h2>
            <div class="price-hero tabular">@rupiah($totalGross)</div>
            <p class="muted tabular">{{ $payments->count() }} pesanan</p>
        </x-glass-card>
        <x-glass-card span="12">
            <div class="glass-table-wrap">
                <table class="glass-table">
                    <thead><tr><th>Tanggal</th><th>Pesanan</th><th class="num-right">Tagihan</th><th class="num-right">Komisi</th><th class="num-right">Pendapatan</th></tr></thead>
                    <tbody>
                        @forelse ($payments as $p)
                            <tr>
                                <td class="tabular">{{ $p->paid_at?->timezone(config('app.timezone'))->format('d/m/Y') }}</td>
                                <td><code class="code-id">{{ $p->order->order_code }}</code><br><span class="muted">{{ $p->order->deviceCategory->damage_name }}</span></td>
                                <td class="num-right">@rupiah($p->gross_amount)</td>
                                <td class="num-right">@rupiah($p->platform_fee)</td>
                                <td class="num-right"><strong>@rupiah($p->technician_earning)</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted">Belum ada pendapatan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-glass-card>
    </div>
</x-layouts.app>
