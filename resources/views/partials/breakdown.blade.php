{{-- Rincian biaya transparan (K1): $estimation, $deliveryFee --}}
<ul class="ledger-list">
    <li class="ledger-row"><span>Biaya jasa</span><strong class="tabular">@rupiah($estimation->service_fee)</strong></li>
    <li class="ledger-row"><span>Suku cadang</span><strong class="tabular">@rupiah($estimation->sparepart_fee)</strong></li>
    <li class="ledger-row"><span>Ongkos kirim</span><strong class="tabular">@rupiah($deliveryFee)</strong></li>
    <li class="ledger-row"><span>Biaya layanan platform</span><strong class="tabular">@rupiah($estimation->platform_service_fee)</strong></li>
    <li class="ledger-row ledger-row--total"><span>Total tagihan</span><strong class="tabular">@rupiah($estimation->total_amount)</strong></li>
</ul>
