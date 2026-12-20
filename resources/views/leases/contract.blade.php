{{--
    The lease itself, shared by the staff page and the client/owner page.
    Needs $lease with property.district, property.branch, client, owner, executedBy.staffProfile, paymentMethod, signatures and payments loaded.
--}}
<section class="card">
    <div class="card-header">
        <h2 class="card-title">Lease agreement</h2>
    </div>
    <div class="card-body">
        <dl class="detail-list">
            <dt>Property</dt>
            <dd>{{ $lease->property->address() }} <span class="text-mono text-muted">{{ $lease->property->reference }}</span></dd>
            <dt>Owner</dt>
            <dd>{{ $lease->owner->name }}</dd>
            <dt>Client</dt>
            <dd>{{ $lease->client->name }}</dd>
            <dt>Term</dt>
            <dd>{{ $lease->term_months }} months, {{ $lease->start_date->format('j M Y') }} to {{ $lease->end_date->format('j M Y') }}</dd>
            <dt>Monthly rent</dt>
            <dd>MVR {{ number_format($lease->monthly_rent, 2) }}</dd>
            <dt>Advance or deposit</dt>
            <dd>MVR {{ number_format($lease->advance_amount, 2) }}</dd>
            <dt>Payment method</dt>
            <dd>{{ $lease->paymentMethod->name }}</dd>
            <dt>Executed by</dt>
            <dd>{{ $lease->executedBy->name }} <span class="text-mono text-muted">{{ $lease->executedBy->staffProfile?->staff_code }}</span> on {{ $lease->executed_at->format('j M Y') }}</dd>
            @foreach (['client' => 'Client signature', 'owner' => 'Owner signature'] as $party => $label)
                @php($signature = $lease->signatures->firstWhere('party', $party))
                <dt>{{ $label }}</dt>
                <dd>{{ $signature ? 'Signed '.$signature->signed_at->format('j M Y, g:i a') : 'Not signed yet' }}</dd>
            @endforeach
            @if ($lease->termination_reason)
                <dt>Ended early</dt>
                <dd>{{ $lease->terminated_at->format('j M Y') }}: {{ $lease->termination_reason }}</dd>
            @endif
        </dl>
    </div>
</section>

<section class="card">
    <div class="card-header">
        <h2 class="card-title">Terms</h2>
    </div>
    <div class="card-body">
        @include('partials.lease-terms')
    </div>
</section>

<section class="card">
    <div class="card-header">
        <h2 class="card-title">Payments</h2>
    </div>
    @if ($lease->status === 'active')
        @php($owed = $lease->advanceOwed())
        @php($unpaid = $lease->firstUnpaidMonth())
        <div class="card-body">
            <dl class="detail-list">
                <dt>Advance</dt>
                <dd>{{ $owed > 0 ? 'MVR '.number_format($owed, 2).' still to pay' : 'Paid' }}</dd>
                <dt>Rent</dt>
                <dd>
                    @if (! $unpaid)
                        Paid for the whole lease
                    @elseif ($unpaid->isFuture() || $unpaid->isCurrentMonth())
                        Next due: {{ $unpaid->format('F Y') }}, MVR {{ number_format($lease->monthly_rent, 2) }} by the 5th
                    @else
                        <b>{{ $unpaid->format('F Y') }} is overdue</b>
                    @endif
                </dd>
                <dt>How to pay</dt>
                <dd>{{ $lease->paymentMethod->name }} at the {{ $lease->property->branch->name }} branch{{ $lease->property->branch->phone ? ' (call '.$lease->property->branch->phone.')' : '' }}, quoting {{ $lease->reference }}. Staff record it and you get a receipt here.</dd>
            </dl>
        </div>
    @endif
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Receipt</th>
                    <th scope="col">For</th>
                    <th scope="col" class="cell-end">Amount (MVR)</th>
                    <th scope="col">Method</th>
                    <th scope="col">Bank reference</th>
                    <th scope="col">Received</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($lease->payments->sortByDesc('received_on') as $payment)
                    <tr>
                        <td class="text-mono">{{ $payment->reference }}</td>
                        <td>{{ $payment->kind === 'rent' ? 'Rent, '.$payment->period_month->format('F Y') : 'Advance' }}</td>
                        <td class="cell-end">{{ number_format($payment->amount, 2) }}</td>
                        <td>{{ $payment->paymentMethod->name }}</td>
                        <td class="text-mono">{{ $payment->bank_reference }}</td>
                        <td>{{ $payment->received_on->format('j M Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-state">No payments recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
