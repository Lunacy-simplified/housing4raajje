{{-- One menu link, highlighted when its route (or the $match pattern) is the current page. --}}
@php($variant = $variant ?? 'side')
<a href="{{ route($route) }}" @class([$variant === 'top' ? 'topnav-link' : 'sidebar-link', 'is-active' => request()->routeIs($match ?? $route)])>{{ $label }}</a>
