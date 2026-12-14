@props([
    'active' => 0,
    'max' => 2,
])

@php
    $activeInt = (int) $active;
    $maxInt = (int) $max;
    $stateClass = match (true) {
        $activeInt >= $maxInt => 'x-capacity-badge--full',
        $activeInt === 1 => 'x-capacity-badge--half',
        default => 'x-capacity-badge--open',
    };
@endphp

<span {{ $attributes->class(['x-capacity-badge', $stateClass]) }}>
    Slot {{ $activeInt }}/{{ $maxInt }}
</span>
