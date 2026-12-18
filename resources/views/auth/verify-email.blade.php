{{--
    Email verification notice (GET /email/verify, route "verification.notice"). Handoff doc section 7.
    Shown to logged-in users who try something that needs a verified email.
    Must keep: POST to route('verification.send') with @csrf, the logout form, session('status'), and any errors.
--}}
@extends('layouts.auth')

@section('title', 'Verify your email')

@section('content')
    <div>
        <h1 class="page-title">Please verify your email to continue</h1>
        <p class="page-subtitle">We've sent a verification link to your email address. Open the email and click the link to verify your account.</p>
    </div>

    @include('partials.status')

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <span>
                @foreach ($errors->all() as $error)
                    {{ $error }}<br>
                @endforeach
            </span>
        </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn btn-primary btn-block">Resend verification email</button>
    </form>

    <div class="mt">
        @include('partials.logout')
    </div>
@endsection
