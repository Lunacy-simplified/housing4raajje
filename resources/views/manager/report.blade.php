{{--
    Branch report for the manager. Receives $branch, $month (first day), $today and $stats [label => value]
    and $staff with their activity counts for the month. The same report downloads as CSV.
--}}
@extends('layouts.app')

@section('title', 'Branch report')

@section('content')
    <x-page-header title="Branch report" :subtitle="$branch->name">
        <x-slot:actions>
            <form method="GET" action="{{ route('manager.dashboard') }}" class="inline-actions">
                <label class="visually-hidden" for="month">Month</label>
                <input type="month" name="month" id="month" class="form-control" value="{{ $month->format('Y-m') }}" max="{{ now()->format('Y-m') }}">
                <button type="submit" class="btn btn-sm">Show</button>
                <button type="submit" name="format" value="csv" class="btn btn-sm">Download CSV</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    @include('partials.verify')
    @include('partials.errors')

    <h2 class="section-label">Today</h2>
    <div class="stat-grid">
        @foreach ($today as $label => $value)
            <x-stat :label="$label" :value="$value" />
        @endforeach
    </div>

    <h2 class="section-label">{{ $month->format('F Y') }}</h2>
    <div class="stat-grid">
        @foreach ($stats as $label => $value)
            <x-stat :label="$label" :value="$value" />
        @endforeach
    </div>

    <div class="stack">
        <x-card title="Staff activity" flush>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Staff member</th>
                            <th scope="col" class="cell-end">Properties approved</th>
                            <th scope="col" class="cell-end">Viewings booked</th>
                            <th scope="col" class="cell-end">Viewings logged</th>
                            <th scope="col" class="cell-end">Leases executed</th>
                            <th scope="col" class="cell-end">Payments recorded</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            <tr>
                                <td><b>{{ $member->name }}</b><small>{{ $member->role->name }} · <span class="text-mono">{{ $member->staffProfile->staff_code }}</span></small></td>
                                <td class="cell-end">{{ $member->verified_properties_count }}</td>
                                <td class="cell-end">{{ $member->scheduled_viewings_count }}</td>
                                <td class="cell-end">{{ $member->logged_viewings_count }}</td>
                                <td class="cell-end">{{ $member->executed_leases_count }}</td>
                                <td class="cell-end">{{ $member->recorded_payments_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
