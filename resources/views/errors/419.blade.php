{{-- 419: the form's security token ran out (the page was left open too long). Going back is the fix. --}}
@extends('layouts.error')

@section('title', 'Page expired')
@section('tone', 'warning')
@section('code', '419')
@section('eyebrow', 'Page expired')
@section('heading', 'That page went stale.')
@section('message', 'For your security, forms expire after a while. Go back, refresh the page and try again.')

@section('icon')
    <path d="M10 30 32 12l22 18" />
    <path d="M16 28v24h32V28" />
    <path d="M38 40a6 6 0 1 1-2-4.5" />
    <path d="M37 33v3h-3" />
@endsection

@section('actions')
    <button type="button" class="btn btn-primary" onclick="history.back()">Go back</button>
    <a class="btn" href="{{ url('/') }}">Back to home</a>
@endsection
