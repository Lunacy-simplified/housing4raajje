{{-- Property search for clients. Receives $properties (12 per page) and $branches [id => name]. --}}
@extends('layouts.app')

@section('title', 'Search')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Find a home</h1>
            <p class="page-subtitle">{{ $properties->total() }} {{ Str::plural('property', $properties->total()) }} available</p>
        </div>
    </div>

    <div class="stack">
        <form method="GET" action="{{ route('client.properties.index') }}" class="card">
            <div class="filter-bar">
                <x-select name="branch_id" label="Location" :options="$branches" :value="request('branch_id')" placeholder="Anywhere" />
                <x-field name="rooms" label="Rooms" type="number" min="1" :value="request('rooms')" />
                <x-field name="max_rent" label="Maximum rent (MVR)" type="number" min="0" :value="request('max_rent')" />
                <div class="filter-bar-end page-actions">
                    <button type="submit" class="btn btn-sm">Search</button>
                    <a href="{{ route('client.properties.index') }}" class="text-link">Clear</a>
                </div>
            </div>
        </form>

        @if ($properties->isEmpty())
            <div class="card">
                <div class="empty-state">No properties match. Try a higher budget or another location.</div>
            </div>
        @else
            <div class="property-grid">
                @foreach ($properties as $property)
                    <a class="property-card" href="{{ route('client.properties.show', $property) }}">
                        @if ($photo = $property->photos->first())
                            <img class="photo-placeholder" src="{{ route('photos.show', $photo) }}" alt="">
                        @else
                            <div class="photo-placeholder">No photo yet</div>
                        @endif
                        <div class="property-card-body">
                            <span class="price">MVR {{ number_format($property->monthly_rent) }} <small>a month</small></span>
                            <div class="property-title">{{ $property->house_name }}</div>
                            <div class="text-muted">{{ $property->rooms }} {{ Str::plural('room', $property->rooms) }} · {{ ucfirst($property->property_type) }}</div>
                            <div class="form-hint">{{ $property->district->name }}, {{ $property->branch->name }}</div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        @if ($properties->hasPages())
            <div class="pg">
                <span>Showing {{ $properties->firstItem() }} to {{ $properties->lastItem() }} of {{ $properties->total() }}</span>
                {{ $properties->links('pagination::bootstrap-4') }}
            </div>
        @endif
    </div>
@endsection
