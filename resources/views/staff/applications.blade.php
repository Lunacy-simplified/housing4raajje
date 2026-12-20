{{-- Rental applications for the branch. Receives $applications and $status (the current filter). --}}
@extends('layouts.app')

@section('title', 'Applications')

@section('content')
    @php($decides = auth()->user()->hasRole('property_specialist', 'branch_manager'))

    <div class="page-header">
        <div>
            <h1 class="page-title">Applications</h1>
        </div>
    </div>

    <nav class="segmented" aria-label="Status">
        @foreach (['submitted' => 'To review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn'] as $value => $label)
            <a class="segmented-item @if ($status === $value) is-active @endif" href="{{ route('staff.applications.index', ['status' => $value]) }}">{{ $label }}</a>
        @endforeach
    </nav>

    @include('partials.errors')

    <div class="stack mt">
        <section class="card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            <th scope="col">Property</th>
                            <th scope="col">Client</th>
                            <th scope="col">Lease wanted</th>
                            <th scope="col">Household</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($applications as $application)
                            <tr>
                                <td><span class="text-mono">{{ $application->reference }}</span><small>Sent {{ $application->submitted_at?->format('j M Y') }}</small></td>
                                <td>
                                    <b>{{ $application->property->house_name }}</b>
                                    <small>MVR {{ number_format($application->property->monthly_rent, 2) }} · {{ $application->property->district->name }}</small>
                                </td>
                                <td>
                                    <b>{{ $application->client->name }}</b>
                                    <small>{{ $application->client->phone }} · budget {{ $application->client->clientProfile->max_monthly_rent ? 'MVR '.number_format($application->client->clientProfile->max_monthly_rent) : 'not given' }}</small>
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
                                <td>{{ $application->leaseTerm->label }}<small>from {{ $application->requested_start_date->format('j M Y') }}</small></td>
                                <td>{{ $application->occupants }} {{ Str::plural('person', $application->occupants) }}<small>{{ $application->employer ?? 'No employer given' }} · {{ $application->income_bracket ?? 'income not given' }}</small></td>
                                <td>
                                    @if ($application->status === 'submitted' && $decides)
                                        <details>
                                            <summary class="text-link text-link-sm">Decide</summary>
                                            <form method="POST" action="{{ route('staff.applications.decide', $application) }}" class="inline-actions mt">
                                                @csrf
                                                @method('PATCH')
                                                <input name="decision_note" class="form-control grow" placeholder="Reason (needed to reject)" aria-label="Reason" maxlength="1000">
                                                <button type="submit" name="decision" value="approved" class="btn btn-sm">Approve</button>
                                                <button type="submit" name="decision" value="rejected" class="btn btn-sm btn-danger">Reject</button>
                                            </form>
                                        </details>
                                    @elseif ($application->lease)
                                        <a href="{{ route('staff.leases.show', $application->lease) }}" class="btn btn-sm">Open lease</a>
                                    @elseif ($application->status === 'approved' && $decides)
                                        <a href="{{ route('staff.leases.create', $application) }}" class="btn btn-sm">Create lease</a>
                                    @else
                                        <span class="text-muted">{{ $application->decision_note ?? '—' }}</span>
                                    @endif
                                    @include('partials.escalate', ['type' => 'application', 'id' => $application->id])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state">Nothing here.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{ $applications->links('pagination::bootstrap-4') }}
    </div>
@endsection
