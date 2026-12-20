{{-- Owner payouts. Receives $payouts (pending first) and $feePercent (the current management fee). --}}
@extends('layouts.app')

@section('title', 'Owner payouts')

@section('content')
    <x-page-header title="Owner payouts" />

    <div class="stack">
        <x-card as="form" method="POST" :action="route('admin.payouts.generate')" flush>
            @csrf
            <div class="filter-bar">
                <x-field name="period_month" label="Prepare payouts for" type="month" :value="now()->format('Y-m')" required />
                <div class="filter-bar-end">
                    <button type="submit" class="btn btn-primary">Prepare payouts</button>
                </div>
            </div>
        </x-card>

        @error('bank_reference')
            <x-alert tone="danger">{{ $message }}</x-alert>
        @enderror

        <x-card flush>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Owner</th>
                            <th scope="col">Month</th>
                            <th scope="col" class="cell-end">Rent collected</th>
                            <th scope="col" class="cell-end">Fee</th>
                            <th scope="col" class="cell-end">To pay</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payouts as $payout)
                            @php($bank = $payout->owner->ownerProfile)
                            <tr>
                                <td>
                                    <b>{{ $payout->owner->name }}</b>
                                    <small>{{ $bank?->bank_name ? "{$bank->bank_name} · {$bank->bank_account_name} · {$bank->bank_account_no}" : 'No bank details yet' }}</small>
                                </td>
                                <td>{{ $payout->period_month->format('F Y') }}</td>
                                <td class="cell-end">{{ number_format($payout->gross_amount, 2) }}</td>
                                <td class="cell-end">{{ number_format($payout->fee_amount, 2) }}</td>
                                <td class="cell-end"><b>{{ number_format($payout->net_amount, 2) }}</b></td>
                                <td>
                                    @if ($payout->status === 'pending')
                                        <form method="POST" action="{{ route('admin.payouts.pay', $payout) }}" class="inline-actions">
                                            @csrf
                                            @method('PATCH')
                                            <input name="bank_reference" class="form-control" placeholder="Transfer reference" aria-label="Transfer reference" required maxlength="60">
                                            <button type="submit" class="btn btn-sm">Mark as paid</button>
                                        </form>
                                    @else
                                        {{ $payout->paid_at->format('j M Y') }}<small class="text-mono">{{ $payout->bank_reference }}</small>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state">No payouts yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{ $payouts->links('pagination::bootstrap-4') }}
    </div>
@endsection
