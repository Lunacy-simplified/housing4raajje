{{-- One conversation. Receives $thread with messages and their senders. Your own messages sit on the right. --}}
@extends('layouts.app')

@section('title', $thread->subject)

@section('content')
    <x-page-header :title="$thread->subject" :back="route('messages.index')" back-label="Messages">
        @if ($thread->property)
            <p class="page-subtitle">About {{ $thread->property->house_name }} <span class="text-mono">{{ $thread->property->reference }}</span></p>
        @endif
    </x-page-header>

    <section class="card card-medium">
        <div class="chat">
            @foreach ($thread->messages as $message)
                <div class="chat-message @if ($message->sender_user_id === auth()->id()) is-mine @endif">
                    <div class="chat-message-meta">
                        <span>{{ $message->sender->name }} ({{ $message->sender->role->name }})</span>
                        <span>{{ $message->created_at->format('j M Y, g:i a') }}</span>
                    </div>
                    {{ $message->body }}
                </div>
            @endforeach
        </div>

        <form method="POST" action="{{ route('messages.reply', $thread) }}" class="card-body">
            @csrf
            <x-textarea name="body" label="Reply" maxlength="2000" required />
            <div class="mt">
                <button type="submit" class="btn btn-primary">Send</button>
            </div>
        </form>
    </section>
@endsection
