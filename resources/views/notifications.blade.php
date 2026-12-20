{{-- In-app notifications, newest first. Opening the page marks them all as read. --}}
@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <x-page-header title="Notifications" />

    <div class="stack">
        <x-card flush>
            <div class="item-list">
                @forelse ($notifications as $notification)
                    <div class="item-list-row">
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
                    <x-empty>Nothing yet.</x-empty>
                @endforelse
            </div>
        </x-card>
    </div>
@endsection
