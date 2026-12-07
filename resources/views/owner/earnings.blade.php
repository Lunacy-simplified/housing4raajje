{{-- Earnings and payouts for an owner. Receives $payouts (newest month first). --}}
@extends('layouts.app')

@section('title', 'Earnings')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Earnings</h1>
            <p class="page-subtitle">Rent collected each month, minus the management fee.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('owner.earnings.download') }}" class="btn">Download statement (CSV)</a>
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-label">Paid to you so far (MVR)</span>
            <b class="stat-value">{{ number_format($payouts->where('status', 'paid')->sum('net_amount'), 2) }}</b>
        </div>
        <div class="stat-card">
            <span class="stat-label">Waiting to be paid (MVR)</span>
            <b class="stat-value">{{ number_format($payouts->where('status', 'pending')->sum('net_amount'), 2) }}</b>
        </div>
    </div>

    <div class="stack">
        <section class="card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Month</th>
                            <th scope="col" class="cell-end">Rent collected</th>
                            <th scope="col" class="cell-end">Fee</th>
                            <th scope="col" class="cell-end">Paid to you</th>
                            <th scope="col">Status</th>
                            <th scope="col">Bank reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payouts as $payout)
                            <tr>
                                <td>{{ $payout->period_month->format('F Y') }}</td>
                                <td class="cell-end">{{ number_format($payout->gross_amount, 2) }}</td>
                                <td class="cell-end">{{ number_format($payout->fee_amount, 2) }} <span class="text-muted">({{ $payout->fee_percent + 0 }}%)</span></td>
                                <td class="cell-end"><b>{{ number_format($payout->net_amount, 2) }}</b></td>
                                <td><x-pill :status="$payout->status" /></td>
                                <td class="text-mono">{{ $payout->bank_reference ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state">No payouts yet. They appear once rent has been collected.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
