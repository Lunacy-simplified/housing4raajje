{{-- Maintenance requests for an owner or client. Receives $properties [id => label] they may report on, and $requests. --}}
@extends('layouts.app')

@section('title', 'Maintenance')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Maintenance</h1>
        </div>
    </div>

    <div class="layout-split">
        <section class="card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Property</th>
                            <th scope="col">Problem</th>
                            <th scope="col">Priority</th>
                            <th scope="col">Status</th>
                            <th scope="col">Reported</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($requests as $request)
                            <tr>
                                <td class="text-mono">{{ $request->property->reference }}</td>
                                <td><b>{{ ucfirst($request->category) }}</b><small>{{ $request->description }}</small></td>
                                <td><x-pill :status="$request->priority" /></td>
                                <td>
                                    <x-pill :status="$request->status" />
                                    @if ($request->assignedTo)
                                        <small>Handled by {{ $request->assignedTo->name }}</small>
                                    @endif
                                    @if ($request->staff_note)
                                        <small>{{ $request->staff_note }}</small>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $request->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty-state">No maintenance requests.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($properties->isNotEmpty())
            <form method="POST" action="{{ route('maintenance.store') }}" enctype="multipart/form-data" class="card">
                @csrf
                <div class="card-header">
                    <h2 class="card-title">Report a problem</h2>
                </div>
                <div class="card-body stack">
                    <x-select name="property_id" label="Property" :options="$properties" required />
                    <x-select name="category" label="Type of problem" placeholder="Choose" required
                        :options="['plumbing' => 'Plumbing', 'electrical' => 'Electrical', 'appliance' => 'Appliance', 'structural' => 'Structural', 'other' => 'Other']" />
                    <x-select name="priority" label="How urgent" value="medium" required
                        :options="['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent']" />
                    <x-textarea name="description" label="What is wrong?" maxlength="2000" required />
                    <x-field name="photo" label="Photo (optional)" type="file" accept="image/*" hint="A picture helps the branch send the right person. Up to 4 MB." />
                </div>
                <div class="form-footer">
                    <button type="submit" class="btn btn-primary">Send request</button>
                </div>
            </form>
        @endif
    </div>
@endsection
