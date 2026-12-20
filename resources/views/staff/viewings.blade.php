{{--
    Viewing log for the branch. Receives $viewings, $open (true = requested and booked ones), $categories [id => label].
    Anyone in the branch can book a slot; only specialists and managers record the outcome.
--}}
@extends('layouts.app')

@section('title', 'Viewings')

@section('content')
    @php($logs = auth()->user()->hasRole('property_specialist', 'branch_manager'))

    <x-page-header title="Viewings" />

    <nav class="segmented" aria-label="Which viewings">
        <a class="segmented-item @if ($open) is-active @endif" href="{{ route('staff.viewings.index') }}">Open</a>
        <a class="segmented-item @if (! $open) is-active @endif" href="{{ route('staff.viewings.index', ['show' => 'past']) }}">Past</a>
    </nav>

    @include('partials.errors')

    <div class="stack mt">
        <x-card flush>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Property</th>
                            <th scope="col">Client</th>
                            <th scope="col">When</th>
                            <th scope="col">Status</th>
                            <th scope="col">{{ $open ? 'Actions' : 'Feedback' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($viewings as $viewing)
                            <tr>
                                <td>
                                    <b>{{ $viewing->property->house_name }}</b>
                                    <small class="text-mono">{{ $viewing->property->reference }}</small>
                                </td>
                                <td><b>{{ $viewing->client->name }}</b><small>{{ $viewing->client->phone }}</small></td>
                                <td>
                                    {{ $viewing->scheduled_for?->format('j M Y, g:i a') ?? 'Not booked' }}
                                    <small>Asked {{ $viewing->requested_at->diffForHumans() }}</small>
                                    @if ($viewing->client_note)
                                        <small>Suits them: {{ $viewing->client_note }}</small>
                                    @endif
                                </td>
                                <td><x-pill :status="$viewing->status" /></td>
                                <td>
                                    @if ($open)
                                        <div class="row-actions">
                                        <x-action-panel :id="'book-'.$viewing->id" :label="$viewing->scheduled_for ? 'Rebook' : 'Book a time'" :button="$logs ? 'text-link text-link-sm' : 'btn btn-sm'">
                                            <form method="POST" action="{{ route('staff.viewings.schedule', $viewing) }}">
                                                @csrf
                                                @method('PATCH')
                                                <label class="form-label" for="when-{{ $viewing->id }}">Date and time</label>
                                                <input type="datetime-local" id="when-{{ $viewing->id }}" name="scheduled_for" class="form-control" aria-label="Date and time"
                                                    value="{{ $viewing->scheduled_for?->format('Y-m-d\TH:i') }}" required>
                                                <div class="panel-actions">
                                                    <button type="submit" class="btn btn-sm btn-primary">{{ $viewing->scheduled_for ? 'Rebook' : 'Book' }}</button>
                                                </div>
                                            </form>
                                        </x-action-panel>
                                        @if ($logs)
                                            <x-action-panel :id="'outcome-'.$viewing->id" label="Record outcome">
                                                <form method="POST" action="{{ route('staff.viewings.log', $viewing) }}" class="stack-sm">
                                                    @csrf
                                                    @method('PATCH')
                                                    @php($outcomes = $viewing->outcomes())
                                                    <select name="status" class="form-control form-select" aria-label="Outcome" required>
                                                        <option value="">Outcome</option>
                                                        @foreach (['completed' => 'Completed', 'no_show' => 'No show', 'declined' => 'Declined', 'cancelled' => 'Cancelled'] as $value => $label)
                                                            @if (in_array($value, $outcomes, true))
                                                                <option value="{{ $value }}">{{ $label }}</option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                    @if (in_array('completed', $outcomes, true))
                                                        <select name="feedback_category_id" class="form-control form-select" aria-label="Main feedback">
                                                            <option value="">Main feedback (if completed)</option>
                                                            @foreach ($categories as $id => $label)
                                                                <option value="{{ $id }}">{{ $label }}</option>
                                                            @endforeach
                                                        </select>
                                                        <textarea name="staff_note" class="form-control" rows="2" placeholder="What the client said" aria-label="Staff note" maxlength="1000"></textarea>
                                                    @else
                                                        <p class="form-hint">Completed and no show open after the booked time.</p>
                                                        <input name="staff_note" class="form-control" placeholder="Reason (the client sees this)" aria-label="Reason" maxlength="1000">
                                                    @endif
                                                    <div class="panel-actions">
                                                        <button type="submit" class="btn btn-sm btn-primary">Save outcome</button>
                                                    </div>
                                                </form>
                                            </x-action-panel>
                                        @endif
                                        </div>
                                    @else
                                        {{ $viewing->feedbackCategory?->label ?? '—' }}
                                        <small>{{ $viewing->staff_note }} @if ($viewing->loggedBy) · logged by {{ $viewing->loggedBy->name }} @endif</small>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty-state">Nothing here.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{ $viewings->links('pagination::bootstrap-4') }}
    </div>
@endsection
