{{-- Create a lease from an approved application. Receives $application and $methods [id => name]. --}}
@extends('layouts.app')

@section('title', 'Create lease')

@section('content')
    <x-page-header title="Create lease" :back="route('staff.leases.index')" back-label="Leases">
        <p class="page-subtitle">
            {{ $application->client->name }} · {{ $application->property->house_name }}, {{ $application->property->district->name }}
            · {{ $application->leaseTerm->label }}
        </p>
    </x-page-header>

    <x-card as="form" method="POST" :action="route('staff.leases.store', $application)" title="Lease terms" class="card-medium">
        @csrf

        <div class="form-grid">
            <x-field name="start_date" label="Rent start date" type="date" :value="max($application->requested_start_date, today())->format('Y-m-d')" required />
            <x-field name="monthly_rent" label="Monthly rent (MVR)" type="number" min="1" step="0.01" :value="$application->property->monthly_rent" required />
            <x-field name="advance_amount" label="Advance payment or deposit (MVR)" type="number" min="0" step="0.01" value="0" required />
            <x-select name="payment_method_id" label="Payment method" :options="$methods" placeholder="Choose" required />
        </div>

        <x-slot:footer>
            <button type="submit" class="btn btn-primary">Create lease</button>
            <a href="{{ route('staff.leases.index') }}" class="btn">Cancel</a>
        </x-slot:footer>
    </x-card>
@endsection
