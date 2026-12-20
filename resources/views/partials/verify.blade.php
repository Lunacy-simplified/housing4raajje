{{-- Email and phone verification reminders, shown on dashboards until both are verified. --}}
@php($user = auth()->user())
@unless ($user->hasVerifiedEmail())
    <x-alert tone="warning">
        {{ $user->email }} isn’t verified. Verify your email to use restricted features.
        <form method="POST" action="{{ route('verification.send') }}" class="mt">
            @csrf
            <button type="submit" class="text-link text-link-sm">Resend verification email</button>
        </form>
    </x-alert>
@endunless
@unless ($user->hasVerifiedPhone())
    <x-alert tone="info">
        Your phone number ({{ $user->phone ?? 'not set' }}) isn’t verified yet. <a class="text-link" href="{{ route('phone.verification.show') }}">Verify your phone</a>
    </x-alert>
@endunless
