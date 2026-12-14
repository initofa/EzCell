@props([
    'variant' => 'default', // default | hero | tinted | sapphire
    'span' => null,         // e.g. 12, 8, 7, 6, 5, 4, 3
    'as' => 'article',
])

@php
    $variantClass = match ($variant) {
        'hero' => 'x-glass-card--hero',
        'tinted' => 'x-glass-card--tinted',
        'sapphire' => 'x-glass-card--sapphire',
        default => '',
    };
    $spanClass = $span ? 'bento-span-' . $span : '';
@endphp

<{{ $as }} {{ $attributes->class(['x-glass-card', $variantClass, $spanClass]) }}>
    {{ $slot }}
</{{ $as }}>
