{{--
    A button that opens a small panel beside it, for a row action that needs a form (a reason, a choice).
    The panel uses the browser's popover, so Escape and a click outside close it and it is never clipped by
    a scrolling table. Props: id (unique on the page), label (button text), button (button classes).
--}}
@props(['id', 'label', 'button' => 'btn btn-sm'])

<button type="button" class="{{ $button }}" popovertarget="{{ $id }}" style="anchor-name: --{{ $id }}">{{ $label }}</button>
<div id="{{ $id }}" popover {{ $attributes->class('action-panel') }} style="position-anchor: --{{ $id }}">
    {{ $slot }}
</div>
