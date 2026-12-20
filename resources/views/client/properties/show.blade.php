{{--
    One listing, for a client. Receives $property, $terms [id => label], $viewing and $application (open ones, or null)
    and $threads (the client's conversations about it).
    BR-08: the owner's phone number is shown only once it's verified.
--}}
@extends('layouts.app')

@section('title', $property->house_name)

@section('content')
    @php($available = $property->availability_status === 'available')

    <x-page-header :title="$property->house_name"
        :back="route('client.properties.index')" back-label="Search">
        @unless ($available)
            <x-slot:tags><x-pill :status="$property->availability_status" /></x-slot:tags>
        @endunless
    </x-page-header>

    @error('viewing')
        <x-alert tone="danger">{{ $message }}</x-alert>
    @enderror

    <div class="layout-split">
        <div class="stack">
            @if ($property->photos->isNotEmpty())
                <div class="thumb-grid">
                    @foreach ($property->photos as $photo)
                        <a href="{{ route('photos.show', $photo) }}" target="_blank" title="Open full size">
                            <img class="photo-placeholder" src="{{ route('photos.show', $photo) }}" alt="Photo {{ $loop->iteration }} of {{ $property->house_name }}" loading="lazy">
                        </a>
                    @endforeach
                </div>
            @endif

            <x-card title="Details">
                @include('partials.property-facts')
                @if ($property->owner->hasVerifiedPhone())
                    <p class="form-hint mt">Owner's phone: <span class="text-mono">{{ $property->owner->phone }}</span></p>
                @endif
            </x-card>

            <x-card as="form" method="POST" :action="route('messages.store')" title="Ask a question">
                @csrf
                @if ($threads->isNotEmpty())
                    <p class="form-hint">Your conversations:</p>
                    <ul class="plain-list mt">
                        @foreach ($threads as $thread)
                            <li><a class="text-link" href="{{ route('messages.show', $thread) }}">{{ $thread->subject }}</a> <span class="text-muted">· {{ $thread->updated_at->diffForHumans() }}</span></li>
                        @endforeach
                    </ul>
                @endif
                <input type="hidden" name="property_id" value="{{ $property->id }}">
                <div class="stack mt">
                    <x-field name="subject" label="Subject" maxlength="150" required />
                    <x-textarea name="body" label="Message" maxlength="2000" required />
                </div>
                <x-slot:footer>
                    <button type="submit" class="btn btn-sm">Send message</button>
                </x-slot:footer>
            </x-card>
        </div>

        @if ($available)
            <div class="stack">
                <x-card title="Viewing">
                    @if ($viewing)
                        <div class="page-tags"><x-pill :status="$viewing->status" /></div>
                        <p class="form-hint mt">{{ $viewing->scheduled_for ? $viewing->scheduled_for->format('j M Y, g:i a') : 'The branch will confirm a date and time.' }}</p>
                    @else
                        <form method="POST" action="{{ route('client.viewings.store', $property) }}" class="stack">
                            @csrf
                            <x-field name="client_note" label="When suits you? (optional)" maxlength="200" placeholder="e.g. weekday evenings, or Saturday morning" />
                            <div>
                                <button type="submit" class="btn btn-sm">Request a viewing</button>
                            </div>
                        </form>
                    @endif
                </x-card>

                <x-card title="Apply to rent">
                    @if ($application)
                        <div class="page-tags"><x-pill :status="$application->status" /></div>
                        <p class="form-hint mt">Application <span class="text-mono">{{ $application->reference }}</span> is with the branch.</p>
                    @elseif (! auth()->user()->hasVerifiedEmail())
                        <p class="form-hint">Verify your email before you apply.</p>
                        <div class="mt">
                            <a href="{{ route('verification.notice') }}" class="btn">Verify email</a>
                        </div>
                    @else
                        <form method="POST" action="{{ route('client.applications.store', $property) }}" class="stack">
                            @csrf
                            <x-select name="lease_term_id" label="Lease length" :options="$terms" placeholder="Choose a length" required />
                            <x-field name="requested_start_date" label="Start date" type="date" :min="now()->format('Y-m-d')" required />
                            <x-field name="occupants" label="People who will live there" type="number" min="1" max="20" value="1" required />
                            <x-field name="employer" label="Employer (optional)" maxlength="120" />
                            <x-select name="income_bracket" label="Monthly income in MVR (optional)" placeholder="Prefer not to say"
                                :options="array_combine(App\Http\Controllers\Client\ApplicationController::INCOME_BRACKETS, App\Http\Controllers\Client\ApplicationController::INCOME_BRACKETS)" />
                            <div>
                                <button type="submit" class="btn btn-primary">Submit application</button>
                            </div>
                        </form>
                    @endif
                </x-card>
            </div>
        @endif
    </div>
@endsection
