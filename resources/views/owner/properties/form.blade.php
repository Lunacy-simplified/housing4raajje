{{--
    Apartment Registration Form, used to create and to edit. Receives $property (new or existing) and $districts.
    The branch is never chosen by hand: it comes from the district.
--}}
@extends('layouts.app')

@section('title', $property->exists ? 'Edit property' : 'Register a property')

@section('content')
    <div class="page-header">
        <div>
            <a class="page-back" href="{{ route('owner.properties.index') }}">My properties</a>
            <h1 class="page-title">{{ $property->exists ? 'Edit '.$property->reference : 'Register a property' }}</h1>
            <p class="page-subtitle">It's saved as a draft first. The branch for its district reviews it after you submit.</p>
        </div>
    </div>

    <form method="POST" class="card card-medium"
        action="{{ $property->exists ? route('owner.properties.update', $property) : route('owner.properties.store') }}">
        @csrf
        @if ($property->exists)
            @method('PUT')
        @endif

        <div class="card-header">
            <h2 class="card-title">Property details</h2>
        </div>

        <div class="card-body">
            <div class="form-grid">
                <x-select name="property_type" label="Property type" :options="['apartment' => 'Apartment', 'flat' => 'Flat']" :value="$property->property_type" required />
                <x-field name="rooms" label="Rooms" type="number" min="1" max="20" :value="$property->rooms" required />
                <x-field name="house_name" label="House or plot name" :value="$property->house_name" maxlength="80" required />
                <x-field name="road" label="Road (magu or goalhi)" :value="$property->road" maxlength="80" required />
                <x-select name="district_id" label="District" :options="$districts" :value="$property->district_id" placeholder="Choose a district" required />
                <x-field name="unit_no" label="Unit number (optional)" :value="$property->unit_no" maxlength="10" />
                <x-field name="floor" label="Floor (optional)" type="number" min="0" max="100" :value="$property->floor" />
                <x-field name="monthly_rent" label="Monthly rent (MVR)" type="number" min="1" step="0.01" :value="$property->monthly_rent" required />
            </div>
            <div class="mt">
                <x-textarea name="description" label="Description (optional)" :value="$property->description" maxlength="2000"
                    hint="What a renter should know: furnished or not, air conditioning, view, what is nearby." />
            </div>
        </div>

        <div class="form-footer">
            <button type="submit" class="btn btn-primary">{{ $property->exists ? 'Save changes' : 'Save draft' }}</button>
            <a href="{{ $property->exists ? route('owner.properties.show', $property) : route('owner.properties.index') }}" class="btn">Cancel</a>
        </div>
    </form>
@endsection
