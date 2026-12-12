{{-- 429: too many tries in a short time (for example more than 5 sign-in attempts in a minute). --}}
@extends('layouts.error')

@section('title', 'Too many requests')
@section('tone', 'warning')
@section('code', '429')
@section('eyebrow', 'Too many requests')
@section('heading', 'Easy there, speedy.')
@section('message', "That's a lot of tries in a short time. Wait a minute, then try again.")

@section('icon')
    <path d="M10 30 32 12l22 18" />
    <path d="M16 28v24h32V28" />
    <circle cx="32" cy="40" r="7" />
    <path d="M32 36v4l3 2" />
@endsection
