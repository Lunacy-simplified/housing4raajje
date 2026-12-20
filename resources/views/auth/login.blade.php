{{--
    Sign in page (GET /login, route "login"). See docs/frontend-handoff.md section 1.
    Must keep: POST to route('login'), @csrf, field names email / password / remember,
    login errors on "email", and session('status') (e.g. after a password reset).
--}}
@extends('layouts.auth')

@section('title', 'Sign in')

@section('content')
    <h1 class="page-title">Sign in</h1>
    <p class="page-subtitle">Welcome back to Housing 4 Raajje.</p>

    @include('partials.status')

    <form method="POST" action="{{ route('login') }}" class="mt">
        @csrf

        <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                class="form-control @error('email') is-invalid @enderror" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <span id="email-error" class="form-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <div class="form-label">
                <label for="password">Password</label>
                <a class="text-link text-link-sm" href="{{ route('password.request') }}">Forgot password?</a>
            </div>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                class="form-control @error('password') is-invalid @enderror" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password')
                <span id="password-error" class="form-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <label class="form-check">
            <input type="checkbox" name="remember"> Remember me
        </label>

        <button type="submit" class="btn btn-primary btn-block mt">Sign in</button>
    </form>

    <p class="divider-label">New to H4R?</p>
    <div class="stack-sm">
        <a class="btn btn-block" href="{{ route('register', 'client') }}">Register as a client</a>
        <a class="btn btn-block" href="{{ route('register', 'owner') }}">Register as a property owner</a>
    </div>
    <p class="form-hint text-center mt">Just looking? <a class="text-link" href="{{ route('home') }}">Browse homes for rent</a>. Staff accounts are created by an administrator.</p>
@endsection
