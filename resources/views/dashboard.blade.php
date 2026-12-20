{{--
    Home page for every portal. Always receives $portal, $steps (what to do next: [text, link, button]) and
    $news (latest unread notifications). Then, by portal:
      Client  $leases (active, with property) and $upcoming ([title, detail, link]: viewings and applications)
      Owner   $properties (up to six), $propertyCount and $waiting (MVR not yet paid out)
      Staff   $work ([label, count, link, oldest items]); only queues with something waiting are shown
      Admin   $work ([label, count, link])
    No count tiles: each section shows the things themselves.
--}}
@extends('layouts.app')

@section('title', $portal)

@section('content')
    @php
        $user = auth()->user();
        $subtitle = $portal === 'Staff' && $user->staffProfile?->branch ? $user->staffProfile->branch->name.' branch' : null;
    @endphp

    @php($title = match ($portal) { 'Staff' => 'Dashboard', 'Owner', 'Client' => 'Home', default => 'Overview' })
    <x-page-header :title="$title" :subtitle="$subtitle" />

    @include('partials.verify')

    @if ($steps)
        <x-card title="Next steps" flush class="mb">
            <div class="item-list">
                @foreach ($steps as [$text, $url, $button])
                    <div class="item-list-row is-centered">
                        <div class="item-list-body">{{ $text }}</div>
                        <a href="{{ $url }}" @class(['btn btn-sm', 'btn-primary' => $loop->first])>{{ $button }}</a>
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif

    @if ($news->isNotEmpty())
        <x-card title="What’s new" flush class="mb">
            <x-slot:actions>
                <a class="text-link text-link-sm" href="{{ route('notifications.index') }}">All notifications</a>
            </x-slot:actions>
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
        </x-card>
    @endif

    @isset($leases)
        @if ($leases->isNotEmpty() || $upcoming->isNotEmpty())
            <div class="layout-grid-2 mb">
                @if ($leases->isNotEmpty())
                    <x-card :title="$leases->count() === 1 ? 'Your home' : 'Your homes'" flush>
                        <div class="item-list">
                            @foreach ($leases as $lease)
                                <div class="item-list-row is-centered">
                                    @include('partials.thumb', ['property' => $lease->property])
                                    <div class="item-list-body">
                                        <b>{{ $lease->property->house_name }}</b>
                                        <small>{{ $lease->property->district->name }} · <span class="nowrap">MVR {{ number_format($lease->monthly_rent) }} a month</span></small>
                                        <small>Until {{ $lease->end_date->format('j M Y') }}</small>
                                    </div>
                                    <a href="{{ route('leases.show', $lease) }}" class="btn btn-sm">Lease</a>
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                @endif
                @if ($upcoming->isNotEmpty())
                    <x-card title="Coming up" flush>
                        <div class="item-list">
                            @foreach ($upcoming as [$what, $detail, $url])
                                <a class="item-list-row is-link" href="{{ $url }}">
                                    <div class="item-list-body"><b>{{ $what }}</b><small>{{ $detail }}</small></div>
                                </a>
                            @endforeach
                        </div>
                    </x-card>
                @endif
            </div>
        @endif
    @endisset

    @isset($properties)
        @if ($properties->isNotEmpty())
            <x-card title="Your properties" flush class="mb">
                @if ($propertyCount > $properties->count())
                    <x-slot:actions><a class="text-link text-link-sm" href="{{ route('owner.properties.index') }}">All {{ $propertyCount }}</a></x-slot:actions>
                @endif
                <div class="item-list">
                    @foreach ($properties as $property)
                        @php($lease = $property->leases->first())
                        <a class="item-list-row is-centered is-link" href="{{ route('owner.properties.show', $property) }}">
                            @include('partials.thumb', ['property' => $property])
                            <div class="item-list-body">
                                <b>{{ $property->house_name }}</b>
                                <small>{{ $property->district->name }} · <span class="nowrap">MVR {{ number_format($property->monthly_rent) }} a month</span>@if ($lease) · {{ $lease->client->name }}@endif</small>
                            </div>
                            @if ($property->verification_status !== 'approved' || ! $property->availability_status)
                                <x-pill :status="$property->verification_status" />
                            @elseif ($property->availability_status !== 'available')
                                <x-pill :status="$property->availability_status" />
                            @endif
                        </a>
                    @endforeach
                </div>
            </x-card>
        @endif
        @if ($waiting > 0)
            <x-card flush class="mb">
                <a class="item-list-row is-centered is-link" href="{{ route('owner.earnings.index') }}">
                    <div class="item-list-body"><b>MVR {{ number_format($waiting) }} to be paid to you</b></div>
                    <span class="text-link text-link-sm">Earnings</span>
                </a>
            </x-card>
        @endif
    @endisset

    @isset($work)
        @if ($portal === 'Staff')
            @php($busy = collect($work)->filter(fn ($q) => $q[1] > 0))
            @if ($busy->isNotEmpty())
                <div class="layout-grid-2">
                    @foreach ($busy as [$label, $count, $url, $items])
                        <x-card flush>
                            <x-slot:title>{{ $label }} <span class="queue-count is-waiting">{{ $count }}</span></x-slot:title>
                            <x-slot:actions><a class="text-link text-link-sm" href="{{ $url }}">All</a></x-slot:actions>
                            <div class="item-list">
                                @foreach ($items as [$what, $detail, $link])
                                    <a class="item-list-row is-link" href="{{ $link }}">
                                        <div class="item-list-body"><b>{{ $what }}</b><small>{{ $detail }}</small></div>
                                    </a>
                                @endforeach
                            </div>
                        </x-card>
                    @endforeach
                </div>
            @else
                <x-empty title="Nothing waiting" />
            @endif
        @else
            <x-card flush>
                <div class="item-list">
                    @foreach ($work as [$label, $count, $url])
                        <a @class(['item-list-row is-centered is-link', 'is-quiet' => $count === 0]) href="{{ $url }}">
                            <div class="item-list-body"><b>{{ $label }}</b></div>
                            <span class="queue-count">{{ $count }}</span>
                        </a>
                    @endforeach
                </div>
            </x-card>
        @endif
    @endisset
@endsection
