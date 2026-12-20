{{--
    Dashboard for every portal. Receives $portal (name), $steps (what to do next: [text, link, button]),
    $news (latest unread notifications) and $stats (a list of [label, number, link]).
--}}
@extends('layouts.app')

@section('title', $portal)

@section('content')
    @php
        $user = auth()->user();
        $subtitle = match ($portal) {
            'Staff' => ($user->staffProfile?->branch?->name ? $user->staffProfile->branch->name.' branch · ' : '').'your work queues.',
            'Owner' => 'Here’s how your properties are doing.',
            'Client' => 'Your search, viewings and lease in one place.',
            default => 'System overview.',
        };
        $linkLabel = $portal === 'Staff' ? 'Open queue →' : 'View →';
    @endphp

    <div class="page-header">
        <div>
            <h1 class="page-title">Welcome, {{ $user->name }}</h1>
            <p class="page-subtitle">{{ $subtitle }}</p>
        </div>
    </div>

    @include('partials.verify')

    @if ($steps)
        <section class="card mb">
            <div class="card-header"><h2 class="card-title">Next steps</h2></div>
            <div class="item-list">
                @foreach ($steps as [$text, $url, $button])
                    <div class="item-list-row is-centered">
                        <div class="item-list-body">{{ $text }}</div>
                        <a href="{{ $url }}" @class(['btn btn-sm', 'btn-primary' => $loop->first])>{{ $button }}</a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($news->isNotEmpty())
        <section class="card mb">
            <div class="card-header">
                <h2 class="card-title">What’s new</h2>
                <a class="text-link text-link-sm" href="{{ route('notifications.index') }}">All notifications</a>
            </div>
            <div class="item-list">
                @foreach ($news as $notification)
                    <div class="item-list-row is-centered">
                        <span class="unread-dot"></span>
                        <div class="item-list-body">
                            <b>{{ $notification->data['title'] }}</b>
                            <small>{{ $notification->data['body'] }} · {{ $notification->created_at->diffForHumans() }}</small>
                        </div>
                        @if ($notification->data['url'])
                            <a href="{{ $notification->data['url'] }}" class="btn btn-sm">Open</a>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="stat-grid">
        @foreach ($stats as [$label, $value, $url])
            <a class="stat-card" href="{{ $url }}">
                <span class="stat-label">{{ $label }}</span>
                <b class="stat-value">{{ $value }}</b>
                @if ($value)
                    <em class="stat-link">{{ $linkLabel }}</em>
                @endif
            </a>
        @endforeach
    </div>
@endsection
