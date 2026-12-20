{{--
    Shared <head> contents for every layout.
    Pages set their tab title with @section('title', 'Sign in'); " · H4R" is added here.
    h4r.css is the only stylesheet (see docs/design.md). h4r.js only adds the phone menu,
    stacked tables and the print button. The design is light-only.
--}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light">
<meta name="theme-color" content="#0F3B38">
<title>@yield('title', 'Housing 4 Raajje') · H4R</title>
<link rel="icon" href="{{ asset('images/logo.svg') }}" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600&family=Newsreader:opsz,wght@6..72,500&display=swap">
<link rel="stylesheet" href="{{ asset('css/h4r.css') }}?v={{ filemtime(public_path('css/h4r.css')) }}">
<script src="{{ asset('js/h4r.js') }}?v={{ filemtime(public_path('js/h4r.js')) }}" defer></script>
