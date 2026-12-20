{{-- One conversation. Receives $thread with messages and their senders. Your own messages sit on the right. --}}
@extends('layouts.app')

@section('title', $thread->subject)

@section('content')
    <div class="page-header">
        <div>
            <a class="page-back" href="{{ route('messages.index') }}">Messages</a>
            <h1 class="page-title">{{ $thread->subject }}</h1>
            @if ($thread->property)
                <p class="page-subtitle">About {{ $thread->property->house_name }} <span class="text-mono">{{ $thread->property->reference }}</span></p>
            @endif
        </div>
    </div>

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

        <div class="card-header">
            <h2 class="card-title">Reply</h2>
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
