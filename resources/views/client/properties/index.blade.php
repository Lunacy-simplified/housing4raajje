{{-- Property search for clients. Receives what App\Support\PropertySearch::run() returns. --}}
@extends('layouts.app')

@section('title', 'Search')

@section('content')
    <x-page-header title="Find a home" />

    <div class="stack">
        @include('partials.property-search', ['action' => 'client.properties.index'])
    </div>
@endsection
