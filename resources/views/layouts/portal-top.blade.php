{{--
    Layout for the owner and client portals: top bar with the menu in it, then a centred main area.
    Only for logged-in users. Used the same way as layouts.portal:
        @extends('layouts.portal-top')
        @section('title', 'Home')
        @section('content') ... @endsection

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

            <button type="button" class="menu-btn btn btn-sm" aria-controls="menu" aria-expanded="false">Menu</button>
            @include('partials.nav-top')

            <div class="topbar-right">
                @include('partials.account-links', ['class' => 'acct'])
                @include('partials.logout')
            </div>
        </header>

        <main class="page-container">
            @include('partials.status')
            @yield('content')
        </main>
    </div>
</body>

</html>
