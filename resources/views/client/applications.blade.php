{{-- A client's rental applications. Receives $applications. --}}
@extends('layouts.app')

@section('title', 'Applications')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Applications</h1>
        </div>
    </div>

    <div class="stack">
        <section class="card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            <th scope="col">Property</th>
                            <th scope="col">Lease length</th>
                            <th scope="col">Start date</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="cell-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($applications as $application)
                            <tr>
                                <td class="text-mono">{{ $application->reference }}</td>
                                <td>
                                    <b>{{ $application->property->house_name }}</b>
                                    <small>{{ $application->property->district->name }}</small>
                                </td>
                                <td>{{ $application->leaseTerm->label }}</td>
                                <td>{{ $application->requested_start_date->format('j M Y') }}</td>
                                <td>
                                    <x-pill :status="$application->status" />
                                    @if ($application->decision_note)
                                        <small>{{ $application->decision_note }}</small>
                                    @endif
                                </td>
                                <td class="cell-end">
                                    @if ($application->status === 'submitted')
                                        <form method="POST" action="{{ route('client.applications.withdraw', $application) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-link text-link-sm">Withdraw</button>
                                        </form>
                                    @elseif ($application->lease)
                                        <a href="{{ route('leases.show', $application->lease) }}" class="btn btn-sm">Open lease</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state">No applications yet. Apply from a property's page.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
