{{--
    Shared <head> contents for every layout.
    Pages set their tab title with @section('title', 'Sign in'); " · H4R" is added here.
    Slate is the single stylesheet: redesign.css. slate-helpers.css only covers
    browser-native controls the mock-up did not draw (pagination, validation,
    <details>). The design is light-only. h4r.js only adds the phone menu
    button and stacked tables.
--}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="theme-color" content="#F6F7F9">
<title>@yield('title', 'Housing 4 Raajje') · H4R</title>
<link rel="icon" href="{{ asset('images/logo.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('css/redesign.css') }}">
<link rel="stylesheet" href="{{ asset('css/slate-helpers.css') }}">
<script src="{{ asset('js/h4r.js') }}" defer></script>
