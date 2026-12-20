{{--
    One listing, for branch staff. Receives $property and $matches (clients the matchmaker found; empty until approved).
    Only specialists and managers see the decision form.
--}}
@extends('layouts.app')

@section('title', $property->reference)

@section('content')
    <x-page-header :title="$property->house_name" :back="route('staff.properties.index')" back-label="Properties">
        @if ($property->verifiedBy)
            <p class="page-subtitle">Approved by {{ $property->verifiedBy->name }} on {{ $property->verified_at->format('j M Y') }}</p>
        @endif
        <x-slot:tags>
            @if ($property->verification_status !== 'approved' || ! $property->availability_status)
                <x-pill :status="$property->verification_status" />
            @else
                <x-pill :status="$property->availability_status" />
            @endif
        </x-slot:tags>
    </x-page-header>

    <div class="layout-split">
        <div class="stack">
            <x-card title="Details">
                @include('partials.property-facts')
            </x-card>

            @if ($property->photos->isNotEmpty())
                <div class="thumb-grid">
                    @foreach ($property->photos as $photo)
                        <img class="photo-placeholder" src="{{ route('photos.show', $photo) }}" alt="Photo of {{ $property->house_name }}" loading="lazy">
                    @endforeach
                </div>
            @endif

            @if ($property->verification_status === 'approved')
                <x-card title="Matching clients" flush>
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">Client</th>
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
                                        <td class="nowrap">MVR {{ number_format($client->clientProfile->max_monthly_rent, 2) }}</td>
                                        <td>{{ $client->clientProfile->preferred_rooms ?? 'Any' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="empty-state">No matching clients yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            @endif
        </div>

        <div class="stack">
            <x-card title="Owner">
                <dl class="detail-list">
                    <dt>Name</dt>
                    <dd>{{ $property->owner->name }}</dd>
                    <dt>Phone</dt>
                    <dd>{{ $property->owner->phone }} {{ $property->owner->hasVerifiedPhone() ? '(verified)' : '(not verified)' }}</dd>
                    <dt>ID or passport</dt>
                    <dd class="text-mono">{{ $property->owner->ownerProfile->national_id_or_passport }}</dd>
                </dl>
            </x-card>

            @if ($property->verification_status === 'pending' && auth()->user()->hasRole('property_specialist', 'branch_manager'))
                <x-card as="form" method="POST" :action="route('staff.properties.decide', $property)" title="Decision">
                    @csrf
                    @method('PATCH')
                    <div class="stack">
                        <x-select name="decision" label="Outcome" placeholder="Choose" required
                            :options="['approved' => 'Approve and publish', 'changes_requested' => 'Send back for changes', 'rejected' => 'Reject']" />
                        <x-textarea name="note" label="Note to the owner" hint="Needed unless you approve." maxlength="1000" />
                    </div>
                    <x-slot:footer>
                        <button type="submit" class="btn btn-primary">Save decision</button>
                    </x-slot:footer>
                </x-card>
            @endif
        </div>
    </div>
@endsection
