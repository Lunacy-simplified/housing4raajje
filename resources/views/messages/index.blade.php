{{-- Conversations. Owners and clients see their own; staff see every conversation in their branch. Receives $threads and $unread (ids of conversations with news for the reader). --}}
@extends('layouts.app')

@section('title', 'Messages')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Messages</h1>
            @unless (auth()->user()->isStaff())
                <p class="page-subtitle">Start a conversation from a property's page. Branch staff can see and answer every message.</p>
            @endunless
        </div>
    </div>

    <div class="stack">
        <section class="card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Subject</th>
                            <th scope="col">Property</th>
                            <th scope="col">Started by</th>
                            <th scope="col">Messages</th>
                            <th scope="col">Last message</th>
                            <th scope="col" class="cell-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($threads as $thread)
                            <tr>
                                <td>
                                    <b>{{ $thread->subject }}</b>
                                    @if ($unread->contains($thread->id))
                                        <span class="badge badge-info">New</span>
                                    @endif
                                </td>
                                <td class="text-mono">{{ $thread->property?->reference ?? '—' }}</td>
                                <td>{{ $thread->createdBy->name }}</td>
                                <td>{{ $thread->messages_count }}</td>
                                <td class="text-muted">{{ $thread->updated_at->diffForHumans() }}</td>
                                <td class="cell-end"><a href="{{ route('messages.show', $thread) }}" class="btn btn-sm">Open</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state">No conversations yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{ $threads->links('pagination::bootstrap-4') }}
    </div>
@endsection
