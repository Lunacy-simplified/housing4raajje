{{-- One menu link, highlighted when its route (or the $match pattern) is the current page. $count adds a number for waiting work. --}}
@php($variant = $variant ?? 'side')
<a href="{{ route($route) }}" @class([$variant === 'top' ? 'topnav-link' : 'sidebar-link', 'is-active' => request()->routeIs($match ?? $route)])>
    {{ $label }}
    @if (! empty($count))
        <span class="nav-count" aria-label="{{ $count }} waiting">{{ $count > 99 ? '99+' : $count }}</span>
    @endif
</a>
