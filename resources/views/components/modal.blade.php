@props([
    'name',
    'title' => '',
    'subtitle' => null,
])

<div
    x-show="openModal === '{{ $name }}'"
    x-cloak
    @keydown.escape.window="if (openModal === '{{ $name }}') openModal = null"
    @click.self="openModal = null"
    class="x-modal-backdrop is-open"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-title-{{ $name }}"
>
    <div class="x-modal">
        <div class="row-between">
            <div>
                <h3 id="modal-title-{{ $name }}" class="tile-title">{{ $title }}</h3>
                @if($subtitle)
                    <span class="muted">{{ $subtitle }}</span>
                @endif
            </div>
            <button type="button" class="chrome-btn" @click="openModal = null" aria-label="Tutup dialog">Tutup</button>
        </div>

        {{ $slot }}
    </div>
</div>
