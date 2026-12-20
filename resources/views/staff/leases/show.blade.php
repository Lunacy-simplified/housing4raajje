{{-- One lease, for branch staff: the contract, payments, and the forms to record a payment or end it. Receives $lease and $methods. --}}
@extends('layouts.app')

@section('title', $lease->reference)

@section('content')
    <div class="page-header">
        <div>
            <a class="page-back" href="{{ route('staff.leases.index') }}">Leases</a>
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

        <div class="stack">
            @if ($lease->status === 'active')
                <form method="POST" action="{{ route('staff.leases.payments.store', $lease) }}" class="card">
                    @csrf
                    <div class="card-header">
                        <h2 class="card-title">Record a payment</h2>
                    </div>
                    <div class="card-body stack">
                        <x-select name="kind" label="Payment for" :options="['rent' => 'Rent', 'advance' => 'Advance or deposit']" value="rent" required />
                        <x-field name="period_month" label="Rent month" type="month" :value="($lease->firstUnpaidMonth() ?? $lease->end_date)->format('Y-m')"
                            :min="$lease->start_date->format('Y-m')" :max="$lease->end_date->format('Y-m')" hint="The first unpaid month. Ignored for an advance." />
                        <x-field name="amount" label="Amount (MVR)" type="number" min="0.01" step="0.01" :value="$lease->monthly_rent" required />
                        <x-select name="payment_method_id" label="Paid by" :options="$methods" :value="$lease->payment_method_id" required />
                        <x-field name="bank_reference" label="Slip or transaction number" maxlength="60" required />
                        <x-field name="received_on" label="Received on" type="date" :value="now()->format('Y-m-d')" :max="now()->format('Y-m-d')" required />
                    </div>
                    <div class="form-footer">
                        <button type="submit" class="btn btn-primary">Record payment</button>
                    </div>
                </form>
            @endif

            @if ($lease->status === 'active' && auth()->user()->hasRole('branch_manager'))
                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Amend lease</h2>
                    </div>
                    <div class="card-body">
                        <details>
                            <summary class="text-link text-link-sm">Change rent, advance or payment method</summary>
                            <form method="POST" action="{{ route('manager.leases.amend', $lease) }}" class="stack mt">
                                @csrf
                                @method('PATCH')
                                <x-field name="monthly_rent" label="Monthly rent (MVR)" type="number" min="1" step="0.01" :value="$lease->monthly_rent" required />
                                <x-field name="advance_amount" label="Advance or deposit (MVR)" type="number" min="0" step="0.01" :value="$lease->advance_amount" required />
                                <x-select name="payment_method_id" label="Paid by" :options="$methods" :value="$lease->payment_method_id" required />
                                <x-textarea name="reason" label="Reason" maxlength="500" required hint="The client and owner see this. The change is logged." />
                                <div>
                                    <button type="submit" class="btn btn-sm">Amend lease</button>
                                </div>
                            </form>
                        </details>
                    </div>
                </section>
            @endif

            @if (in_array($lease->status, ['pending_signature', 'active'], true))
                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Problems</h2>
                    </div>
                    <div class="card-body">
                        @if (auth()->user()->hasRole('property_specialist', 'branch_manager'))
                            <form method="POST" action="{{ route('staff.leases.terminate', $lease) }}" class="stack">
                                @csrf
                                @method('PATCH')
                                <x-textarea name="termination_reason" label="{{ $lease->status === 'active' ? 'End this lease early' : 'Cancel before signing' }}" maxlength="1000" required />
                                <div>
                                    <button type="submit" class="btn btn-danger">{{ $lease->status === 'active' ? 'End lease' : 'Cancel lease' }}</button>
                                </div>
                            </form>
                        @endif
                        @include('partials.escalate', ['type' => 'lease', 'id' => $lease->id])
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection
