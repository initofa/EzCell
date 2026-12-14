@php use App\Support\Format; @endphp
<x-mail::message>
# Estimasi biaya siap ditinjau

Halo {{ $order->customer->name }},

Teknisi telah menyelesaikan diagnosis untuk **{{ $order->device_brand_model }}**. Mohon tinjau rincian biaya sebelum perbaikan dimulai.

<x-mail::table>
| Rincian | Biaya |
| :------ | ----: |
| Biaya jasa | {{ Format::rupiah($order->estimation->service_fee) }} |
| Suku cadang | {{ Format::rupiah($order->estimation->sparepart_fee) }} |
| Ongkos kirim | {{ Format::rupiah($order->delivery_fee) }} |
| Biaya layanan | {{ Format::rupiah($order->estimation->platform_service_fee) }} |
| **Total** | **{{ Format::rupiah($order->estimation->total_amount) }}** |
</x-mail::table>

Perbaikan hanya dimulai setelah Anda menyetujui estimasi. Menolak estimasi tidak dikenai biaya.

<x-mail::button :url="route('customer.orders.show', $order)">
Tinjau dan Putuskan
</x-mail::button>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
