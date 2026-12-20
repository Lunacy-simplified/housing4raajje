{{--
    One number at a glance. Becomes a link when it has an href; a zero is shown quieter.
        <x-stat label="Open tickets" :value="$open" :href="route('staff.tickets.index')" link="Open queue" />
--}}
@props(['label', 'value', 'href' => null, 'link' => 'View'])
@php($zero = $value === 0 || $value === '0')
<{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['stat-card', 'is-zero' => $zero]) }}>
    <span class="stat-label">{{ $label }}</span>
    <b class="stat-value">{{ $value }}</b>
    @if ($href && ! $zero)
        <em class="stat-link">{{ $link }} →</em>
    @endif
    {{ $slot }}
</{{ $href ? 'a' : 'div' }}>
