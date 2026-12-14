<x-mail::message>
# {{ $headline }}

{{ $body }}

<x-mail::panel>
Kode pesanan: **{{ $order->order_code }}**
Status: {{ $order->status->label() }}
</x-mail::panel>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
