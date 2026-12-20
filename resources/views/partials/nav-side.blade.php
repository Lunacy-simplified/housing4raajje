{{--
    Side menu for staff portals. Each role only sees links it is allowed to open.
    Add a line here when a new page is built. Notifications and the profile live in the top bar.
--}}
@php($user = auth()->user())
@php($queues = \App\Support\WorkQueues::for($user))

<nav class="sidebar" id="menu" aria-label="Main menu">
    @if ($user->hasRole('system_admin'))
        @include('partials.nav-link', ['route' => 'admin.dashboard', 'label' => 'Overview'])
        <span class="sidebar-group-label">People</span>
        @include('partials.nav-link', ['route' => 'admin.staff.index', 'label' => 'Staff', 'match' => 'admin.staff.*'])
        @include('partials.nav-link', ['route' => 'admin.people.index', 'label' => 'Owners and clients', 'match' => 'admin.people.*'])
        <span class="sidebar-group-label">Finance</span>
        @include('partials.nav-link', ['route' => 'admin.payouts.index', 'label' => 'Owner payouts', 'match' => 'admin.payouts.*'])
        <span class="sidebar-group-label">System</span>
        @include('partials.nav-link', ['route' => 'admin.lookups.index', 'label' => 'Master data', 'match' => 'admin.lookups.*'])
        @include('partials.nav-link', ['route' => 'admin.settings.index', 'label' => 'Settings', 'match' => 'admin.settings.*'])
        @include('partials.nav-link', ['route' => 'admin.audit.index', 'label' => 'Audit log'])
    @else
        @if ($user->hasRole('branch_manager'))
            @include('partials.nav-link', ['route' => 'manager.dashboard', 'label' => 'Branch report'])
            @include('partials.nav-link', ['route' => 'manager.staff.index', 'label' => 'Branch staff', 'match' => 'manager.staff.*'])
            @include('partials.nav-link', ['route' => 'manager.escalations.index', 'navBadge' => $queues['escalations'] ?? 0, 'label' => 'Escalations', 'match' => 'manager.escalations.*'])
        @else
            @include('partials.nav-link', ['route' => 'staff.dashboard', 'label' => 'Dashboard'])
        @endif
        <span class="sidebar-group-label">Work</span>
        @include('partials.nav-link', ['route' => 'staff.properties.index', 'navBadge' => $queues['properties'] ?? 0, 'label' => 'Properties', 'match' => 'staff.properties.*'])
        @include('partials.nav-link', ['route' => 'staff.applications.index', 'navBadge' => $queues['applications'] ?? 0, 'label' => 'Applications', 'match' => 'staff.applications.*'])
        @include('partials.nav-link', ['route' => 'staff.viewings.index', 'navBadge' => $queues['viewings'] ?? 0, 'label' => 'Viewings', 'match' => 'staff.viewings.*'])
        @include('partials.nav-link', ['route' => 'staff.leases.index', 'navBadge' => $queues['leases'] ?? 0, 'label' => 'Leases', 'match' => 'staff.leases.*'])
        @include('partials.nav-link', ['route' => 'staff.maintenance.index', 'navBadge' => $queues['maintenance'] ?? 0, 'label' => 'Maintenance', 'match' => 'staff.maintenance.*'])
        <span class="sidebar-group-label">Front desk</span>
        @include('partials.nav-link', ['route' => 'staff.inquiries.index', 'navBadge' => $queues['inquiries'] ?? 0, 'label' => 'Inquiries', 'match' => 'staff.inquiries.*'])
        @include('partials.nav-link', ['route' => 'staff.tickets.index', 'navBadge' => $queues['tickets'] ?? 0, 'label' => 'Support tickets', 'match' => 'staff.tickets.*'])
        @include('partials.nav-link', ['route' => 'staff.contacts.index', 'label' => 'Contacts', 'match' => 'staff.contacts.*'])
        @include('partials.nav-link', ['route' => 'messages.index', 'label' => 'Messages', 'match' => 'messages.*'])
    @endif
    @include('partials.logout', ['class' => 'menu-only'])
</nav>
