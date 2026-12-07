{{--
    Forgot password page (GET /forgot-password, route "password.request"). Handoff doc section 8.
    Must keep: POST to route('password.email'), @csrf, field "email", errors on "email", session('status').
    The status message is always the same whether or not the email exists, so the page never reveals who has an account.
--}}
@extends('layouts.auth')

@section('title', 'Forgot Password')

@section('content')
    <div>
        <h1 class="page-title">Forgot your password?</h1>
        <p class="page-subtitle">Enter your email. If it's registered, we'll send you a link to choose a new password.</p>
    </div>

    @include('partials.status')

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                class="form-control @error('email') is-invalid @enderror" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <span id="email-error" class="form-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary btn-block">Send reset link</button>
    </form>

    <p class="form-hint mt">The link works once and expires after 15 minutes.</p>
    <p class="form-hint mt"><a class="text-link" href="{{ route('login') }}">Back to sign in</a></p>
@endsection
