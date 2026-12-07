{{-- In-app notifications, newest first. Opening the page marks them all as read. --}}
@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Notifications</h1>
        </div>
    </div>

    <div class="stack">
        <section class="card">
            <div class="item-list">
                @forelse ($notifications as $notification)
                    <div class="item-list-row">
                        <span class="unread-dot @if ($notification->read_at) is-read @endif"></span>
                        <div class="item-list-body">
                            <b>{{ $notification->data['title'] }}</b>
                            @if (! $notification->read_at)
                                <span class="badge badge-info">New</span>
                            @endif
                            <small>{{ $notification->data['body'] }}</small>
                            <small>{{ $notification->created_at->diffForHumans() }}</small>
                        </div>
                        @if ($notification->data['url'])
                            <a href="{{ $notification->data['url'] }}" class="btn btn-sm">Open</a>
                        @endif
                    </div>
                @empty
                    <div class="empty-state">Nothing yet.</div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
