{{-- Email and phone verification reminders, shown on dashboards until both are verified. --}}
@php($user = auth()->user())
@unless ($user->hasVerifiedEmail() && $user->hasVerifiedPhone())
    @unless ($user->hasVerifiedEmail())
        <div class="alert alert-warning">
            <div>
                <span>{{ $user->email }} isn’t verified. Verify your email to use restricted features.</span>
                <form method="POST" action="{{ route('verification.send') }}" class="mt">
                    @csrf
                    <button type="submit" class="text-link text-link-sm">Resend verification email</button>
                </form>
            </div>
        </div>
    @endunless
    @unless ($user->hasVerifiedPhone())
        <div class="alert alert-info">
            <span>Your phone number ({{ $user->phone ?? 'not set' }}) isn’t verified yet. <a class="text-link" href="{{ route('phone.verification.show') }}">Verify your phone</a></span>
        </div>
    @endunless
@endunless
