{{-- Rental applications for the branch. Receives $applications and $status (the current filter). --}}
@extends('layouts.app')

@section('title', 'Applications')

@section('content')
    @php($decides = auth()->user()->hasRole('property_specialist', 'branch_manager'))

    <x-page-header title="Applications" />

    <nav class="segmented" aria-label="Status">
        @foreach (['submitted' => 'To review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn'] as $value => $label)
            <a class="segmented-item @if ($status === $value) is-active @endif" href="{{ route('staff.applications.index', ['status' => $value]) }}">{{ $label }}</a>
        @endforeach
    </nav>

    @include('partials.errors')

    <div class="stack mt">
        <x-card flush>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            <th scope="col">Property</th>
                            <th scope="col">Client</th>
                            <th scope="col">Lease wanted</th>
                            <th scope="col">Household</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($applications as $application)
                            <tr>
                                <td><span class="text-mono">{{ $application->reference }}</span><small class="nowrap">Sent {{ $application->submitted_at?->format('j M Y') }}</small></td>
                                <td>
                                    <b>{{ $application->property->house_name }}</b>
                                    <small><span class="nowrap">MVR {{ number_format($application->property->monthly_rent) }}</span> · {{ $application->property->district->name }}</small>
                                </td>
                                <td>
                                    <b>{{ $application->client->name }}</b>
                                    <small>{{ $application->client->phone }} · budget <span class="nowrap">{{ $application->client->clientProfile->max_monthly_rent ? 'MVR '.number_format($application->client->clientProfile->max_monthly_rent) : 'not given' }}</span></small>
                                    @php($seen = $viewings[$application->property_id.'-'.$application->client_user_id] ?? null)
                                    <small>
                                        @if (! $seen)
                                            Hasn't viewed it
                                        @elseif ($seen->status === 'scheduled')
                                            Viewing booked {{ $seen->scheduled_for->format('j M Y') }}
                                        @else
                                            Viewing {{ str_replace('_', ' ', $seen->status) }}{{ $seen->feedbackCategory ? ': '.$seen->feedbackCategory->label : '' }}
                                        @endif
                                    </small>
                                </td>
                                <td class="nowrap">{{ $application->leaseTerm->label }}<small>from {{ $application->requested_start_date->format('j M Y') }}</small></td>
                                <td>{{ $application->occupants }} {{ Str::plural('person', $application->occupants) }}<small>{{ $application->employer ?? 'No employer given' }} · {{ $application->income_bracket ?? 'income not given' }}</small></td>
                                <td><div class="row-actions">
                                    @if ($application->status === 'submitted' && $decides)
                                        <x-action-panel :id="'decide-'.$application->id" label="Decide">
                                            <form method="POST" action="{{ route('staff.applications.decide', $application) }}">
                                                @csrf
                                                @method('PATCH')
                                                <label class="form-label" for="decision-note-{{ $application->id }}">Reason <span class="text-muted">(needed to reject)</span></label>
                                                <textarea id="decision-note-{{ $application->id }}" name="decision_note" class="form-control" rows="2" maxlength="1000"></textarea>
                                                <div class="panel-actions">
                                                    <button type="submit" name="decision" value="rejected" class="btn btn-sm btn-danger">Reject</button>
                                                    <button type="submit" name="decision" value="approved" class="btn btn-sm btn-primary">Approve</button>
                                                </div>
                                            </form>
                                        </x-action-panel>
                                    @elseif ($application->lease)
                                        <a href="{{ route('staff.leases.show', $application->lease) }}" class="btn btn-sm">Open lease</a>
                                    @elseif ($application->status === 'approved' && $decides)
                                        <a href="{{ route('staff.leases.create', $application) }}" class="btn btn-sm">Create lease</a>
                                    @else
                                        <span class="text-muted">{{ $application->decision_note ?? '—' }}</span>
                                    @endif
                                    @include('partials.escalate', ['type' => 'application', 'id' => $application->id])
                                </div></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state">Nothing here.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{ $applications->links('pagination::bootstrap-4') }}
    </div>
@endsection
