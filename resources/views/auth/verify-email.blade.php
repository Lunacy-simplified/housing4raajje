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
        <p class="page-subtitle">We sent a link to <b>{{ auth()->user()->email }}</b>. Open the email and select the link. It can take a minute to arrive; check your spam folder too.</p>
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

    <p class="form-hint text-center mt">
        <a class="text-link" href="{{ route(auth()->user()->dashboardRoute()) }}">Back to your dashboard</a>
    </p>

    <div class="mt">
        @include('partials.logout')
    </div>
@endsection
