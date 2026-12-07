{{--
    One listing, for branch staff. Receives $property and $matches (clients the matchmaker found; empty until approved).
    Only specialists and managers see the decision form.
--}}
@extends('layouts.app')

@section('title', $property->reference)

@section('content')
    <div class="page-header">
        <div>
            <a class="page-back" href="{{ route('staff.properties.index') }}">Properties</a>
            <h1 class="page-title">{{ $property->house_name }}</h1>
            <div class="page-tags">
                <x-pill :status="$property->verification_status" />
                @if ($property->availability_status)
                    <x-pill :status="$property->availability_status" />
                @endif
            </div>
            @if ($property->verifiedBy)
                <p class="page-subtitle">Approved by {{ $property->verifiedBy->name }} on {{ $property->verified_at->format('j M Y') }}</p>
            @endif
        </div>
    </div>

    <div class="layout-split">
        <div class="stack">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Details</h2>
                </div>
                <div class="card-body">
                    @include('partials.property-facts')
                </div>
            </section>

            @if ($property->photos->isNotEmpty())
                <div class="thumb-grid">
                    @foreach ($property->photos as $photo)
                        <img class="photo-placeholder" src="{{ route('photos.show', $photo) }}" alt="Photo of {{ $property->house_name }}">
                    @endforeach
                </div>
            @endif

            @if ($property->verification_status === 'approved')
                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Matching clients</h2>
                    </div>
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">Matching client</th>
                                    <th scope="col">Phone</th>
                                    <th scope="col">Maximum rent</th>
                                    <th scope="col">Rooms wanted</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($matches as $client)
                                    <tr>
                                        <td><b>{{ $client->name }}</b><small>{{ $client->email }}</small></td>
                                        <td>{{ $client->phone }}</td>
                                        <td>MVR {{ number_format($client->clientProfile->max_monthly_rent, 2) }}</td>
                                        <td>{{ $client->clientProfile->preferred_rooms ?? 'Any' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="empty-state">No client's budget and preferred location match this property yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif
        </div>

        <div class="stack">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Owner</h2>
                </div>
                <div class="card-body">
                    <dl class="detail-list">
                        <dt>Name</dt>
                        <dd>{{ $property->owner->name }}</dd>
                        <dt>Phone</dt>
                        <dd>{{ $property->owner->phone }} {{ $property->owner->hasVerifiedPhone() ? '(verified)' : '(not verified)' }}</dd>
                        <dt>ID or passport</dt>
                        <dd class="text-mono">{{ $property->owner->ownerProfile->national_id_or_passport }}</dd>
                    </dl>
                </div>
            </section>

            @if ($property->verification_status === 'pending' && auth()->user()->hasRole('property_specialist', 'branch_manager'))
                <form method="POST" action="{{ route('staff.properties.decide', $property) }}" class="card">
                    @csrf
                    @method('PATCH')
                    <div class="card-header">
                        <h2 class="card-title">Decision</h2>
                    </div>
                    <div class="card-body stack">
                        <x-select name="decision" label="Outcome" placeholder="Choose" required
                            :options="['approved' => 'Approve and publish', 'changes_requested' => 'Send back for changes', 'rejected' => 'Reject']" />
                        <x-textarea name="note" label="Note to the owner" hint="Needed unless you approve." maxlength="1000" />
                    </div>
                    <div class="form-footer">
                        <button type="submit" class="btn btn-primary">Save decision</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection
