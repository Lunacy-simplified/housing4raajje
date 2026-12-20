{{-- Conversations. Owners and clients see their own; staff see every conversation in their branch. Receives $threads and $unread (ids of conversations with news for the reader). --}}
@extends('layouts.app')

@section('title', 'Messages')

@section('content')
    <x-page-header title="Messages" />

    <div class="stack">
        <x-card flush>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Subject</th>
                            <th scope="col">Property</th>
                            <th scope="col">Started by</th>
                            <th scope="col">Last message</th>
                            <th scope="col" class="cell-end"><span class="visually-hidden">Actions</span></th>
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
                                <td class="text-muted">{{ $thread->updated_at->diffForHumans() }}</td>
                                <td class="cell-end"><a href="{{ route('messages.show', $thread) }}" class="btn btn-sm">Open</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty-state">No conversations yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{ $threads->links('pagination::bootstrap-4') }}
    </div>
@endsection
