{{-- 403: signed in, but this role isn't allowed here (for example a client opening /admin). --}}
@extends('layouts.error')

@section('title', 'Access denied')
@section('tone', 'danger')
@section('code', '403')
@section('eyebrow', 'Access denied')
@section('heading', "This door isn't for you.")
@section('message', "You're in the right place, but your account doesn't have the key. If you think you should be here, ask an administrator.")

@section('icon')
    <path d="M10 30 32 12l22 18" />
    <path d="M16 28v24h32V28" />
    <rect x="26" y="34" width="12" height="10" rx="1.5" />
    <path d="M29 34v-3a3 3 0 0 1 6 0v3" />
@endsection
