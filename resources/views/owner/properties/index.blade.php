{{-- An owner's properties. Receives $properties. --}}
@extends('layouts.app')

@section('title', 'My properties')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">My properties</h1>
        </div>
        <div class="page-actions">
            <a href="{{ route('owner.properties.create') }}" class="btn btn-primary">Register a property</a>
        </div>
    </div>

    <div class="stack">
        <section class="card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            <th scope="col">Address</th>
                            <th scope="col">Rooms</th>
                            <th scope="col">Monthly rent</th>
                            <th scope="col">Review</th>
                            <th scope="col">Availability</th>
                            <th scope="col" class="cell-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($properties as $property)
                            <tr>
                                <td class="text-mono">{{ $property->reference }}</td>
                                <td>{{ $property->address() }}</td>
                                <td>{{ $property->rooms }}</td>
                                <td>MVR {{ number_format($property->monthly_rent, 2) }}</td>
                                <td><x-pill :status="$property->verification_status" /></td>
                                <td>
                                    @if ($property->availability_status)
                                        <x-pill :status="$property->availability_status" />
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="cell-end"><a href="{{ route('owner.properties.show', $property) }}" class="btn btn-sm">Open</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty-state">You haven't registered a property yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
