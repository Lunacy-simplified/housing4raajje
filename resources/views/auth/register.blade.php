{{--
    Register page for clients and owners (GET /register/client and /register/owner). Handoff doc section 2.
    Receives $type: 'client' or 'owner'.
    Must keep: POST to route('register', $type), @csrf, field names name / email / phone /
    national_id_or_passport (owners only) / password / password_confirmation / terms (value 1).
--}}
@extends('layouts.auth')

@section('title', 'Register as ' . ucfirst($type))

@section('content')
    {{-- Slate mock: the account-type switch sits above the heading. --}}
    <nav class="segmented" aria-label="Account type">
        <a class="segmented-item @if ($type === 'client') is-active @endif" href="{{ route('register', 'client') }}" @if ($type === 'client') aria-current="page" @endif>Client</a>
        <a class="segmented-item @if ($type === 'owner') is-active @endif" href="{{ route('register', 'owner') }}" @if ($type === 'owner') aria-current="page" @endif>Property owner</a>
    </nav>

    @if ($type === 'owner')
        <h1 class="page-title mt">Create an owner account</h1>
        <p class="page-subtitle">List your apartments and track rent in one place.</p>
    @else
        <h1 class="page-title mt">Create a client account</h1>
        <p class="page-subtitle">Search homes, book viewings and sign your lease online.</p>
    @endif

    <form method="POST" action="{{ route('register', $type) }}">
        @csrf

        <div class="form-group">
            <label class="form-label" for="name">Full name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" maxlength="255"
                class="form-control @error('name') is-invalid @enderror" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name')
                <span id="name-error" class="form-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                class="form-control @error('email') is-invalid @enderror" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <span id="email-error" class="form-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="phone">Mobile number</label>
            <div class="input-group">
                <span class="input-group-prefix">+960</span>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required inputmode="numeric" autocomplete="tel-national"
                    class="form-control @error('phone') is-invalid @enderror" aria-describedby="phone-hint @error('phone') phone-error @enderror" @error('phone') aria-invalid="true" @enderror>
            </div>
            <span id="phone-hint" class="form-hint">7 digits, starting with 7 or 9 (for example 7771234)</span>
            @error('phone')
                <span id="phone-error" class="form-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        {{-- Owners only: the controller requires it for owners and ignores it for clients. --}}
        @if ($type === 'owner')
            <div class="form-group">
                <label class="form-label" for="national_id_or_passport">National ID or passport number</label>
                <input id="national_id_or_passport" type="text" name="national_id_or_passport" value="{{ old('national_id_or_passport') }}" required maxlength="30"
                    class="form-control text-mono @error('national_id_or_passport') is-invalid @enderror" @error('national_id_or_passport') aria-invalid="true" aria-describedby="nid-error" @enderror>
                @error('national_id_or_passport')
                    <span id="nid-error" class="form-error" role="alert">{{ $message }}</span>
                @enderror
            </div>
        @endif

        <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                class="form-control @error('password') is-invalid @enderror" aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
            <span id="password-hint" class="form-hint">At least 8 characters, with letters and numbers</span>
            @error('password')
                <span id="password-error" class="form-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-check">
                <input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required>
                I accept the <a class="text-link" href="{{ route('terms') }}" target="_blank">terms and conditions</a>
            </label>
            @error('terms')
                <span class="form-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary btn-block">Create account</button>
    </form>

    <p class="form-hint text-center mt">Already have an account? <a class="text-link" href="{{ route('login') }}">Sign in</a></p>
@endsection
