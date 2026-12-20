{{-- One menu link, highlighted when its route (or the $match pattern) is the current page. $navBadge adds a number for waiting work (not $count: an include sees the page's variables, and pages use $count). --}}
@php($variant = $variant ?? 'side')
<a href="{{ route($route) }}" @class([$variant === 'top' ? 'topnav-link' : 'sidebar-link', 'is-active' => request()->routeIs($match ?? $route)])>
    {{ $label }}
    @if (! empty($navBadge))
        <span class="nav-count" aria-label="{{ $navBadge }} waiting">{{ $navBadge > 99 ? '99+' : $navBadge }}</span>
    @endif
</a>
