{{-- One lease, for its client or owner. Receives $lease and $party ('client' or 'owner'). Signing asks for the password again. --}}
@extends('layouts.app')

@section('title', $lease->reference)

@section('content')
    <div class="page-header">
        <div>
            <a class="page-back" href="{{ route('leases.index') }}">Leases</a>
            <h1 class="page-title">{{ $lease->reference }}</h1>
            <div class="page-tags"><x-pill :status="$lease->status" :label="$lease->statusLabel()" /></div>
        </div>
        <div class="page-actions">
            <button type="button" class="btn print-btn" hidden>Print</button>
        </div>
    </div>

    <div class="layout-split">
        <div class="stack">
            @include('leases.contract')
        </div>

        @if ($lease->status === 'pending_signature' && ! $lease->signatures->contains('party', $party))
            <form method="POST" action="{{ route('leases.sign', $lease) }}" class="card">
                @csrf
                <div class="card-header">
                    <h2 class="card-title">Sign this lease</h2>
                </div>
                <div class="card-body">
                    <p class="form-hint">By signing you agree to the terms shown. Enter your password to confirm it's you. The lease starts once both the client and the owner have signed.</p>
                    <div class="mt">
                        <x-field name="password" label="Your password" type="password" autocomplete="current-password" required />
                    </div>
                </div>
                <div class="form-footer">
                    <button type="submit" class="btn btn-primary">Sign lease</button>
                </div>
            </form>
        @endif
    </div>
@endsection
