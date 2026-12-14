@props([
    'current' => 3, // 0..5
    'cancelled' => false,
    'alpineBind' => false,
])

@php
    $steps = [
        'Diajukan',
        'Dikonfirmasi',
        'Dijemput atau Diantar',
        'Diproses',
        'Selesai',
        'Bergaransi',
    ];
@endphp

<div {{ $attributes->class(['x-status-stepper']) }} aria-label="Enam tahapan status pesanan">
    <div class="stepper-line" aria-hidden="true">
        <div
            class="stepper-line__fill"
            @if($alpineBind)
                :style="`transform: scaleX(${orderState === 'DIBATALKAN' ? 0.5 : currentStepIndex / 5})`"
            @else
                style="transform: scaleX({{ $cancelled ? 0.5 : min(5, max(0, (int) $current)) / 5 }});"
            @endif
        ></div>
    </div>

    <ol class="stepper-list">
        @foreach($steps as $idx => $label)
            <li
                @if($alpineBind)
                    class="stepper-item"
                    :class="{
                        'is-cancelled': orderState === 'DIBATALKAN' && {{ $idx }} === 3,
                        'is-done': orderState !== 'DIBATALKAN' && {{ $idx }} < currentStepIndex,
                        'is-current': orderState !== 'DIBATALKAN' && {{ $idx }} === currentStepIndex
                    }"
                @else
                    @class([
                        'stepper-item',
                        'is-cancelled' => $cancelled && $idx === 3,
                        'is-done' => ! $cancelled && $idx < (int) $current,
                        'is-current' => ! $cancelled && $idx === (int) $current,
                    ])
                @endif
            >
                <span class="stepper-node">{{ $idx + 1 }}</span>
                <span class="stepper-label">{{ $label }}</span>
            </li>
        @endforeach
    </ol>
</div>
