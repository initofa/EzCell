@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false])
<div class="field">
    <label class="field__label" for="f-{{ $name }}">{{ $label }}</label>
    <input
        id="f-{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password' && $type !== 'file') value="{{ old($name, $value) }}" @endif
        @if ($required) required @endif
        {{ $attributes->class(['input']) }}
        @error($name) aria-invalid="true" @enderror
    />
    @if ($hint)<span class="muted">{{ $hint }}</span>@endif
    @error($name)<span class="field__error">{{ $message }}</span>@enderror
</div>
