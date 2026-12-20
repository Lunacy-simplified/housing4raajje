{{-- Verification queue for the staff member's branch. Receives $properties and $status (the current filter). --}}
@extends('layouts.app')

@section('title', 'Properties')

@section('content')
    <x-page-header title="Properties" />

    <nav class="segmented" aria-label="Review stage">
        @foreach (['pending' => 'To check', 'changes_requested' => 'Sent back', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label)
            <a class="segmented-item @if ($status === $value) is-active @endif" href="{{ route('staff.properties.index', ['status' => $value]) }}">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="stack mt">
        <x-card flush>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            <th scope="col">Address</th>
                            <th scope="col">Owner</th>
                            <th scope="col">Rooms</th>
                            <th scope="col">Monthly rent</th>
                            <th scope="col">Submitted</th>
                            <th scope="col" class="cell-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($properties as $property)
                            <tr>
                                <td class="text-mono">{{ $property->reference }}</td>
                                <td>{{ $property->address() }}</td>
                                <td>{{ $property->owner->name }}</td>
                                <td>{{ $property->rooms }}</td>
                                <td class="nowrap">MVR {{ number_format($property->monthly_rent, 2) }}</td>
                                <td class="text-muted">{{ $property->submitted_at?->diffForHumans() ?? '—' }}</td>
                                <td class="cell-end"><a href="{{ route('staff.properties.show', $property) }}" class="btn btn-sm">Open</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty-state">Nothing here.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{ $properties->links('pagination::bootstrap-4') }}
    </div>
@endsection
