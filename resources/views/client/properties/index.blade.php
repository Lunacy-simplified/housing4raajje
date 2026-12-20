{{-- Property search for clients. Receives what App\Support\PropertySearch::run() returns. --}}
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
        @include('partials.property-search', ['action' => 'client.properties.index'])
    </div>
@endsection
