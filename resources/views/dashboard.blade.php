{{--
    Dashboard for every portal. Receives $portal (name) and $stats: a list of [label, number, link].
    Each tile is a real work queue for the signed-in role.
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
            <h1 class="page-title">Welcome, {{ auth()->user()->name }}</h1>
            <p class="page-subtitle">{{ $subtitle }}</p>
        </div>
    </div>

    @include('partials.verify')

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
