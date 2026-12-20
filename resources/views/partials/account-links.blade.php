{{--
    Notifications bell, avatar and the signed-in user's name in the top bar.
    The bell links to the notifications page and shows how many are unread.
    Avatar and name both open the profile.
--}}
@php
    $user = auth()->user();
    $unread = $user->unreadNotifications()->count();
    $initials = collect(preg_split('/\s+/', trim($user->name)))
        ->filter()
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->take(2)
        ->implode('');
@endphp
<a class="notif-bell" href="{{ route('notifications.index') }}" aria-label="Notifications{{ $unread ? " ($unread unread)" : '' }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2-3v-3a7 7 0 0 1 4-6"/><path d="M9 17v1a3 3 0 0 0 6 0v-1"/></svg>
    @if ($unread)
        <span class="notif-bell-count" aria-hidden="true">{{ $unread > 9 ? '9+' : $unread }}</span>
    @endif
</a>
<a class="avatar" href="{{ route('profile.edit') }}" title="Your profile" aria-label="Your profile">{{ $initials }}</a>
<a class="topbar-user" href="{{ route('profile.edit') }}">{{ $user->name }}</a>
@unless ($user->hasVerifiedPhone())
    <a class="text-link text-link-sm" href="{{ route('phone.verification.show') }}">Verify phone</a>
@endunless
