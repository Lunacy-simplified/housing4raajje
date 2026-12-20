{{-- An owner's or client's leases. Receives $leases. --}}
@extends('layouts.app')

@section('title', 'Leases')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Leases</h1>
        </div>
    </div>

    <div class="stack">
        <section class="card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Lease</th>
                            <th scope="col">Property</th>
                            <th scope="col">Runs</th>
                            <th scope="col" class="cell-end">Monthly rent (MVR)</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="cell-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($leases as $lease)
                            <tr>
                                <td class="text-mono">{{ $lease->reference }}</td>
                                <td><b>{{ $lease->property->house_name }}</b><small>{{ $lease->property->district->name }}</small></td>
                                <td>{{ $lease->start_date->format('j M Y') }} to {{ $lease->end_date->format('j M Y') }}</td>
                                <td class="cell-end">{{ number_format($lease->monthly_rent, 2) }}</td>
                                <td><x-pill :status="$lease->status" :label="$lease->statusLabel()" /></td>
                                <td class="cell-end">
                                    <a href="{{ route('leases.show', $lease) }}" class="btn btn-sm">
                                        {{ $lease->status === 'pending_signature' && ! $lease->signatures->contains('signed_by_user_id', auth()->id()) ? 'Read and sign' : 'Open' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state">No leases yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
