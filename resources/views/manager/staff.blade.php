{{-- A manager's own branch staff and their salaries. Receives $staff (each with the current salary loaded, if any). --}}
@extends('layouts.app')

@section('title', 'Branch staff')

@section('content')
    <x-page-header title="Branch staff" />

    @include('partials.errors')

    <div class="stack">
        <x-card flush>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Staff member</th>
                            <th scope="col">Role</th>
                            <th scope="col">Current salary</th>
                            <th scope="col">Record a new salary</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            @php($salary = $member->staffProfile->compensations->first())
                            <tr>
                                <td><b>{{ $member->name }}</b>@unless ($member->is_active) <span class="badge badge-neutral">Inactive</span>@endunless<small><span class="text-mono">{{ $member->staffProfile->staff_code }}</span>@if ($member->staffProfile->job_title && $member->staffProfile->job_title !== $member->role->name) · {{ $member->staffProfile->job_title }}@endif</small></td>
                                <td>{{ $member->role->name }}</td>
                                <td>
                                    @if ($salary)
                                        MVR {{ number_format($salary->monthly_salary, 2) }}<small>since {{ $salary->effective_from->format('j M Y') }}</small>
                                    @else
                                        Not recorded
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('manager.staff.salary', $member) }}" class="inline-actions">
                                        @csrf
                                        <input type="number" name="monthly_salary" class="form-control" min="0" step="0.01" placeholder="MVR a month" aria-label="Monthly salary" required>
                                        <input type="date" name="effective_from" class="form-control" value="{{ now()->format('Y-m-d') }}" aria-label="From" required>
                                        <button type="submit" class="btn btn-sm">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
