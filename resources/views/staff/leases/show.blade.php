{{-- One lease, for branch staff: the contract, payments, and the forms to record a payment or end it. Receives $lease and $methods. --}}
@extends('layouts.app')

@section('title', $lease->reference)

@section('content')
    <x-page-header :title="$lease->reference" :back="route('staff.leases.index')" back-label="Leases">
        <x-slot:tags><x-pill :status="$lease->status" :label="$lease->statusLabel()" /></x-slot:tags>
        <x-slot:actions>
            <button type="button" class="btn print-btn" hidden>Print</button>
        </x-slot:actions>
    </x-page-header>

    <div class="layout-split">
        <div class="stack">
            @include('leases.contract')
        </div>

        <div class="stack">
            @if ($lease->status === 'active')
                <x-card as="form" method="POST" :action="route('staff.leases.payments.store', $lease)" title="Record a payment">
                    @csrf
                    <div class="stack">
                        <x-select name="kind" label="Payment for" :options="['rent' => 'Rent', 'advance' => 'Advance or deposit']" value="rent" required />
                        <x-field name="period_month" label="Rent month" type="month" :value="($lease->firstUnpaidMonth() ?? $lease->end_date)->format('Y-m')"
                            :min="$lease->start_date->format('Y-m')" :max="$lease->end_date->format('Y-m')" hint="Ignored for an advance." />
                        <x-field name="amount" label="Amount (MVR)" type="number" min="0.01" step="0.01" :value="$lease->monthly_rent" required />
                        <x-select name="payment_method_id" label="Paid by" :options="$methods" :value="$lease->payment_method_id" required />
                        <x-field name="bank_reference" label="Slip or transaction number" maxlength="60" required />
                        <x-field name="received_on" label="Received on" type="date" :value="now()->format('Y-m-d')" :max="now()->format('Y-m-d')" required />
                    </div>
                    <x-slot:footer>
                        <button type="submit" class="btn btn-primary">Record payment</button>
                    </x-slot:footer>
                </x-card>
            @endif

            @if ($lease->status === 'active' && auth()->user()->hasRole('branch_manager'))
                <x-card>
                    <details>
                            <summary class="text-link text-link-sm">Change rent, advance or payment method</summary>
                            <form method="POST" action="{{ route('manager.leases.amend', $lease) }}" class="stack mt">
                                @csrf
                                @method('PATCH')
                                <x-field name="monthly_rent" label="Monthly rent (MVR)" type="number" min="1" step="0.01" :value="$lease->monthly_rent" required />
                                <x-field name="advance_amount" label="Advance or deposit (MVR)" type="number" min="0" step="0.01" :value="$lease->advance_amount" required />
                                <x-select name="payment_method_id" label="Paid by" :options="$methods" :value="$lease->payment_method_id" required />
                                <x-textarea name="reason" label="Reason" maxlength="500" required hint="The client and owner see this." />
                                <div>
                                    <button type="submit" class="btn btn-sm">Amend lease</button>
                                </div>
                            </form>
                    </details>
                </x-card>
            @endif

            @if (in_array($lease->status, ['pending_signature', 'active'], true))
                <x-card title="Problems">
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
                </x-card>
            @endif
        </div>
    </div>
@endsection
