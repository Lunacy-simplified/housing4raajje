{{--
    One form field: label, control, hint and error. See docs/design.md.
        <x-field name="road" label="Road" :value="$property->road" required />
    Pass a control in the slot to replace the input (select, textarea).
--}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
@php
    // Screen readers: the input points at its hint and its error (e.g. "email-hint email-error"),
    // the same pattern the sign-in and register pages use.
    $describedBy = trim(($hint ? $name . '-hint' : '') . ' ' . ($errors->has($name) ? $name . '-error' : ''));
@endphp
<div class="form-group">
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($errors->has($name)) aria-invalid="true" @endif
            {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
    @endif
    @if ($hint)
        <span id="{{ $name }}-hint" class="form-hint">{{ $hint }}</span>
    @endif
    @error($name)
        <span id="{{ $name }}-error" class="form-error" role="alert">{{ $message }}</span>
    @enderror
</div>
