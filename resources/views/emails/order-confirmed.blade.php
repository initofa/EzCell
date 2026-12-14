<x-mail::message>
# Pesanan dikonfirmasi

Halo {{ $order->customer->name }},

Teknisi **{{ $order->technician?->technicianProfile?->workshop_name ?? $order->technician?->name }}** menerima pesanan servis **{{ $order->device_brand_model }}** Anda.

<x-mail::panel>
Kode pesanan: **{{ $order->order_code }}**
Metode: {{ $order->handover_method->label() }}
</x-mail::panel>

<x-mail::button :url="route('customer.orders.show', $order)">
Lihat Status Pesanan
</x-mail::button>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
