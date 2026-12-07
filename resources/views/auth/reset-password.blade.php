{{--
    Reset password page, opened from the email link (GET /reset-password/{token}, route "password.reset"). Handoff doc section 8.
    Receives $token and $email.
    Must keep: POST to route('password.update'), @csrf, hidden "token", fields email / password / password_confirmation,
    errors on "email" (bad or expired link) and "password".
--}}
@extends('layouts.auth')

@section('title', 'Reset Password')

@section('content')
    <div>
        <h1 class="page-title">Choose a new password</h1>
        <p class="page-subtitle">You'll be signed out on your other devices.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email"
                class="form-control @error('email') is-invalid @enderror" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <span id="email-error" class="form-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password">New password</label>
            <input id="password" type="password" name="password" required autofocus autocomplete="new-password"
                class="form-control @error('password') is-invalid @enderror" aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
            <span id="password-hint" class="form-hint">At least 8 characters, with letters and numbers</span>
            @error('password')
                <span id="password-error" class="form-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="form-control">
        </div>

        <button type="submit" class="btn btn-primary btn-block">Reset password</button>
    </form>

    <p class="form-hint mt">Link expired? <a class="text-link" href="{{ route('password.request') }}">Request a new one</a></p>
@endsection
