{{--
    500: something broke in the app. Never show technical details here (they could leak
    private data); Laravel already writes them to storage/logs/laravel.log.
    While APP_DEBUG=true (local development) Laravel shows its own debug page instead of this one.
--}}
@extends('layouts.error')

@section('title', 'Server error')
@section('tone', 'danger')
@section('code', '500')
@section('eyebrow', 'Server error')
@section('heading', 'Something broke on our side.')
@section('message', "It's not you, it's us. The error has been logged. Try again in a moment.")

@section('icon')
    <path d="M10 30 32 12l22 18" />
    <path d="M16 28v24h32V28" />
    <path d="M31 30l4 5-4 3 4 6-2 4" />
@endsection

@section('actions')
    <a class="btn btn-primary" href="{{ url('/') }}">Back to home</a>
    <button type="button" class="btn" onclick="location.reload()">Try again</button>
@endsection
