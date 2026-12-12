{{--
    Layout for the error pages in resources/views/errors/ (403, 404, 419, 429, 500, 503).
    Laravel shows errors/<code>.blade.php automatically when that error happens, so no route
    or controller is needed.

    Kept deliberately simple and safe: it does NOT use auth() or the database, because a 500
    error can happen when those are the thing that broke. "Back to home" goes to "/", which
    sends signed-in people to their dashboard and everyone else to the sign-in page.

    Each error page fills these sections:
        @section('title')     tab title, e.g. 'Page not found'
        @section('tone')      primary | danger | warning | neutral (colour of the icon and tag)
        @section('code')      the number, e.g. 404
        @section('eyebrow')   short label above the title
        @section('heading')   the big title
        @section('message')   one or two friendly sentences
        @section('icon')      the inner shapes of the 64x64 icon (the <svg> wrapper is here)
        @section('actions')   optional: replaces the default two buttons
--}}
<!DOCTYPE html>
<html lang="en">

<head>
    @include('partials.head')
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="{{ asset('css/error-pages.css') }}">
</head>

<body>
    <header class="topbar">
        <a class="topbar-brand" href="{{ url('/') }}" aria-label="H4R home">@include('partials.logo-mark')</a>
        <span class="topbar-portal">Property management</span>
    </header>

    <main class="error-page">
        <section class="error-box error-@yield('tone', 'primary')" aria-labelledby="error-title">
            <div class="error-icon" aria-hidden="true">
                <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round" stroke-linejoin="round">@yield('icon')</svg>
            </div>

            <p class="error-eyebrow">@yield('eyebrow')</p>
            <h1 class="error-title" id="error-title">@yield('heading')</h1>
            <p class="error-message">@yield('message')</p>
            <span class="error-code">Error @yield('code')</span>

            <div class="error-actions">
                @section('actions')
                    <a class="btn btn-primary" href="{{ url('/') }}">Back to home</a>
                    <button type="button" class="btn" onclick="history.back()">Go back</button>
                @show
            </div>

            <p class="error-foot">Need a hand? Contact your branch or an administrator.</p>
        </section>
    </main>
</body>

</html>
