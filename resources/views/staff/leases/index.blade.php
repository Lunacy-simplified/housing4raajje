{{-- Leases for the branch. Receives $ready (approved applications without a lease yet) and $leases. --}}
@extends('layouts.app')

@section('title', 'Leases')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Leases</h1>
        </div>
    </div>

    <div class="stack">
        @if ($ready->isNotEmpty())
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Ready for a lease</h2>
                </div>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Property</th>
                                <th scope="col">Client</th>
                                <th scope="col">Lease wanted</th>
                                <th scope="col" class="cell-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ready as $application)
                                <tr>
                                    <td><b>{{ $application->property->house_name }}</b><small class="text-mono">{{ $application->reference }}</small></td>
                                    <td>{{ $application->client->name }}</td>
                                    <td>{{ $application->leaseTerm->label }} from {{ $application->requested_start_date->format('j M Y') }}</td>
                                    <td class="cell-end">
                                        @if (auth()->user()->hasRole('property_specialist', 'branch_manager'))
                                            <a href="{{ route('staff.leases.create', $application) }}" class="btn btn-sm">Create lease</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Lease</th>
                            <th scope="col">Property</th>
                            <th scope="col">Client</th>
                            <th scope="col">Owner</th>
                            <th scope="col">Runs</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="cell-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($leases as $lease)
                            <tr>
                                <td class="text-mono">{{ $lease->reference }}</td>
                                <td>{{ $lease->property->house_name }}</td>
                                <td>{{ $lease->client->name }}</td>
                                <td>{{ $lease->owner->name }}</td>
                                <td>{{ $lease->start_date->format('j M Y') }} to {{ $lease->end_date->format('j M Y') }}</td>
                                <td><x-pill :status="$lease->status" :label="$lease->statusLabel()" /></td>
                                <td class="cell-end"><a href="{{ route('staff.leases.show', $lease) }}" class="btn btn-sm">Open</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty-state">No leases yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{ $leases->links('pagination::bootstrap-4') }}
    </div>
@endsection
