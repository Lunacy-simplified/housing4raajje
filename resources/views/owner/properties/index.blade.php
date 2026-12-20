{{-- An owner's properties. Receives $properties. --}}
@extends('layouts.app')

@section('title', 'My properties')

@section('content')
    <x-page-header title="My properties">
        <x-slot:actions>
            <a href="{{ route('owner.properties.create') }}" class="btn btn-primary">Register a property</a>
        </x-slot:actions>
    </x-page-header>

    <div class="stack">
        <x-card flush>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            <th scope="col">Address</th>
                            <th scope="col">Rooms</th>
                            <th scope="col">Monthly rent</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="cell-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($properties as $property)
                            <tr>
                                <td class="text-mono">{{ $property->reference }}</td>
                                <td>{{ $property->address() }}</td>
                                <td>{{ $property->rooms }}</td>
                                <td class="nowrap">MVR {{ number_format($property->monthly_rent, 2) }}</td>
                                <td>
                                    @if ($property->verification_status !== 'approved' || ! $property->availability_status)
                                        <x-pill :status="$property->verification_status" />
                                    @elseif ($property->availability_status !== 'available')
                                        <x-pill :status="$property->availability_status" />
                                    @endif
                                </td>
                                <td class="cell-end"><a href="{{ route('owner.properties.show', $property) }}" class="btn btn-sm">Open</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state">You haven't registered a property yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
