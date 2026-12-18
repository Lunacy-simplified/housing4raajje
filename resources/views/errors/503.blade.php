{{-- 503: the site is in maintenance mode (php artisan down). Only "Try again" makes sense. --}}
@extends('layouts.error')

@section('title', 'Down for maintenance')
@section('tone', 'neutral')
@section('code', '503')
@section('eyebrow', 'Down for maintenance')
@section('heading', "We're doing some upkeep.")
@section('message', "H4R is down for a short while for maintenance. It'll be back soon.")

@section('icon')
    <path d="M10 30 32 12l22 18" />
    <path d="M16 28v24h32V28" />
    <circle cx="36" cy="36" r="4" />
    <path d="M33 39l-7 7" />
@endsection

@section('actions')
    <button type="button" class="btn btn-primary" onclick="location.reload()">Try again</button>
@endsection
