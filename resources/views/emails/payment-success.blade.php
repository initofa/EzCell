@php use App\Support\Format; @endphp
<x-mail::message>
# Pembayaran diterima

Halo {{ $order->customer->name }},

Pembayaran sebesar **{{ Format::rupiah($order->payment?->gross_amount) }}** untuk pesanan **{{ $order->order_code }}** sudah kami terima. E-receipt dan sertifikat garansi akan tersedia setelah perangkat Anda dikonfirmasi kembali oleh teknisi.

<x-mail::button :url="route('customer.orders.show', $order)">
Lihat Pesanan
</x-mail::button>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
