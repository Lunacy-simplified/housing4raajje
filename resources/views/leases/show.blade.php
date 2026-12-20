{{-- One lease, for its client or owner. Receives $lease and $party ('client' or 'owner'). Signing asks for the password again. --}}
@extends('layouts.app')

@section('title', $lease->reference)

@section('content')
    <x-page-header :title="$lease->reference" :back="route('leases.index')" back-label="Leases">
        <x-slot:tags><x-pill :status="$lease->status" :label="$lease->statusLabel()" /></x-slot:tags>
        <x-slot:actions>
            <button type="button" class="btn print-btn" hidden>Print</button>
        </x-slot:actions>
    </x-page-header>

    <div class="layout-split">
        <div class="stack">
            @include('leases.contract')
        </div>

        @if ($lease->status === 'pending_signature' && ! $lease->signatures->contains('party', $party))
            <x-card as="form" method="POST" :action="route('leases.sign', $lease)" title="Sign this lease">
                @csrf
                <p class="form-hint">Enter your password to sign. The lease starts once both client and owner have signed.</p>
                <div class="mt">
                    <x-field name="password" label="Your password" type="password" autocomplete="current-password" required />
                </div>
                <x-slot:footer>
                    <button type="submit" class="btn btn-primary">Sign lease</button>
                </x-slot:footer>
            </x-card>
        @endif
    </div>
@endsection
