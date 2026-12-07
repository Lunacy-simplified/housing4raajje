{{--
    Phone verification page (GET /phone/verify, route "phone.verification.show"). Handoff doc section 11.
    Uses auth()->user()->phone and auth()->user()->hasVerifiedPhone().
    Must keep: POST to route('phone.verification.send') (no fields), POST to route('phone.verification.verify')
    with field "code", @csrf on both, errors on "code", session('status').
--}}
@extends('layouts.auth')

@section('title', 'Verify your phone')

@section('content')
    @php($user = auth()->user())

    <div>
        <h1 class="page-title">Verify your phone</h1>
        <p class="page-subtitle">Optional. For owners, your number only shows on your listings once it's verified.</p>
    </div>

    <div class="card">
        <div class="item-list-row is-centered">
            <div class="item-list-body">
                <span class="form-hint">Phone number</span>
                <b class="text-mono">{{ $user->phone ?? 'Not set' }}</b>
            </div>
            @if ($user->hasVerifiedPhone())
                <span class="badge badge-success">Phone verified ✓</span>
            @else
                <span class="badge badge-warning">Not verified</span>
            @endif
        </div>
    </div>

    @include('partials.status')

    @unless ($user->hasVerifiedPhone())
        {{-- Sending an SMS takes a moment: the button is disabled after the first click so it can't be sent twice. --}}
        <form method="POST" action="{{ route('phone.verification.send') }}" class="mt" onsubmit="this.querySelector('button').disabled = true">
            @csrf
            <span class="form-hint">We'll text a 6-digit code to this number. It expires in 10 minutes.</span>
            <div class="mt">
                <button type="submit" class="btn">Send code</button>
            </div>
        </form>

        <form method="POST" action="{{ route('phone.verification.verify') }}" class="mt">
            @csrf

            <div class="form-group">
                <label class="form-label" for="code">Code</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required
                    placeholder="000000"
                    class="form-control is-code @error('code') is-invalid @enderror" aria-describedby="code-hint @error('code') code-error @enderror" @error('code') aria-invalid="true" @enderror>
                <span id="code-hint" class="form-hint">After 5 wrong tries, ask for a new code. Up to 5 codes a day.</span>
                @error('code')
                    <span id="code-error" class="form-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary btn-block">Verify</button>
        </form>
    @endunless

    <p class="form-hint mt"><a class="text-link" href="{{ route($user->dashboardRoute()) }}">Back to dashboard</a></p>
@endsection
