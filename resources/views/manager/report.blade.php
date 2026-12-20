{{--
    Branch report for the manager. Receives $branch, $month (first day), $today and $stats [label => value]
    and $staff with their activity counts for the month. The same report downloads as CSV.
--}}
@extends('layouts.app')

@section('title', 'Branch report')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Welcome, {{ auth()->user()->name }}</h1>
            <p class="page-subtitle">{{ $branch->name }} branch report for {{ $month->format('F Y') }}</p>
        </div>
        <form method="GET" action="{{ route('manager.dashboard') }}" class="page-actions inline-actions">
            <label class="visually-hidden" for="month">Month</label>
            <input type="month" name="month" id="month" class="form-control" value="{{ $month->format('Y-m') }}" max="{{ now()->format('Y-m') }}">
            <button type="submit" class="btn btn-sm">Show</button>
            <button type="submit" name="format" value="csv" class="btn btn-sm">Download CSV</button>
        </form>
    </div>

    @include('partials.verify')
    @include('partials.errors')

    <h2 class="section-label">Today</h2>
    <div class="stat-grid">
        @foreach ($today as $label => $value)
            <div class="stat-card">
                <span class="stat-label">{{ $label }}</span>
                <b class="stat-value">{{ $value }}</b>
            </div>
        @endforeach
    </div>

    <h2 class="section-label">{{ $month->format('F Y') }}</h2>
    <div class="stat-grid">
        @foreach ($stats as $label => $value)
            <div class="stat-card">
                <span class="stat-label">{{ $label }}</span>
                <b class="stat-value">{{ $value }}</b>
            </div>
        @endforeach
    </div>

    <div class="stack">
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Staff activity, {{ $month->format('F Y') }}</h2>
            </div>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Staff member</th>
                            <th scope="col">Role</th>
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
                                <td><b>{{ $member->name }}</b><small class="text-mono">{{ $member->staffProfile->staff_code }}</small></td>
                                <td>{{ $member->role->name }}</td>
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
        </section>
    </div>
@endsection
