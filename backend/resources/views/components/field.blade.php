@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'ltr' => false])
<div>
    <label class="label" for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" class="input"
           value="{{ $type === 'password' ? '' : old($name, $value) }}" @if ($ltr) dir="ltr" @endif {{ $attributes }}>
    @if ($hint) <p class="hint">{{ $hint }}</p> @endif
    @error($name) <p class="error">{{ $message }}</p> @enderror
</div>
