{{-- Top menu for the owner and client portals. Add a line here when a new page is built. On phones it opens from the Menu button and ends with Log out. --}}
@php($user = auth()->user())
@php($queues = \App\Support\WorkQueues::for($user))

<nav class="topnav" id="menu" aria-label="Main menu">
    @include('partials.nav-link', ['route' => $user->dashboardRoute(), 'label' => 'Home', 'variant' => 'top'])
    @if ($user->hasRole('owner'))
        @include('partials.nav-link', ['route' => 'owner.properties.index', 'label' => 'Properties', 'match' => 'owner.properties.*', 'variant' => 'top'])
        @include('partials.nav-link', ['route' => 'leases.index', 'navBadge' => $queues['leases'], 'label' => 'Leases', 'match' => 'leases.*', 'variant' => 'top'])
        @include('partials.nav-link', ['route' => 'owner.earnings.index', 'label' => 'Earnings', 'match' => 'owner.earnings.*', 'variant' => 'top'])
    @else
        @include('partials.nav-link', ['route' => 'client.properties.index', 'label' => 'Search', 'match' => 'client.properties.*', 'variant' => 'top'])
        @include('partials.nav-link', ['route' => 'client.viewings.index', 'label' => 'Viewings', 'match' => 'client.viewings.*', 'variant' => 'top'])
        @include('partials.nav-link', ['route' => 'client.applications.index', 'label' => 'Applications', 'match' => 'client.applications.*', 'variant' => 'top'])
        @include('partials.nav-link', ['route' => 'leases.index', 'navBadge' => $queues['leases'], 'label' => 'Leases', 'match' => 'leases.*', 'variant' => 'top'])
    @endif
    @include('partials.nav-link', ['route' => 'maintenance.index', 'label' => 'Maintenance', 'match' => 'maintenance.*', 'variant' => 'top'])
    @include('partials.nav-link', ['route' => 'messages.index', 'navBadge' => $queues['messages'], 'label' => 'Messages', 'match' => 'messages.*', 'variant' => 'top'])
    @include('partials.logout', ['class' => 'menu-only'])
</nav>
