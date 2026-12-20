{{--
    Layout for staff portals (admin, branch manager, property specialist, receptionist):
    top bar (logo, portal label, notifications, avatar, name, log out) + side menu + main area.
    Only for logged-in users.

    How to use it in a page:
        @extends('layouts.portal')
        @section('title', 'Staff')
        @section('content')
            ...the page...
        @endsection

    Success messages (session('status')) are shown automatically at the top of the main area.
--}}
@php($user = auth()->user())
<!DOCTYPE html>
<html lang="en">

<head>
    @include('partials.head')
</head>

<body>
    <div class="app">
        <header class="topbar">
            <a class="topbar-brand" href="{{ route($user->dashboardRoute()) }}" aria-label="H4R home">
                @include('partials.logo-mark')
            </a>
            <span class="topbar-portal">{{ $user->role->name }}@if ($user->staffProfile?->branch?->name) · {{ $user->staffProfile->branch->name }}@endif</span>
            <button type="button" class="menu-btn btn btn-sm" aria-controls="menu" aria-expanded="false">Menu</button>
            <div class="topbar-right">
                @include('partials.account-links', ['class' => 'acct'])
                @include('partials.logout')
            </div>
        </header>

        <div class="app-shell">
            @include('partials.nav-side')

            <main class="main-content">
                @include('partials.status')
                @yield('content')
            </main>
        </div>
    </div>
</body>

</html>
