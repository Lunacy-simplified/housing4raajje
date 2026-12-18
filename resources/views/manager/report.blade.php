{{-- Branch report for the manager. Receives $branch, $stats [label => value] and $staff with their activity counts. --}}
@extends('layouts.app')

@section('title', 'Branch report')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Welcome, {{ auth()->user()->name }}</h1>
            <p class="page-subtitle">{{ $branch->name }} branch, {{ now()->format('F Y') }}</p>
        </div>
    </div>

    @include('partials.verify')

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
                <h2 class="card-title">Staff activity</h2>
            </div>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Staff member</th>
                            <th scope="col">Role</th>
                            <th scope="col" class="cell-end">Properties approved</th>
                            <th scope="col" class="cell-end">Viewings logged</th>
                            <th scope="col" class="cell-end">Leases executed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            <tr>
                                <td><b>{{ $member->name }}</b><small class="text-mono">{{ $member->staffProfile->staff_code }}</small></td>
                                <td>{{ $member->role->name }}</td>
                                <td class="cell-end">{{ $member->verified_properties_count }}</td>
                                <td class="cell-end">{{ $member->logged_viewings_count }}</td>
                                <td class="cell-end">{{ $member->executed_leases_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
