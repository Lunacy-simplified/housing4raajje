{{--
    Staff list for system administrators (GET /admin/staff, route "admin.staff.index"). Handoff doc section 4.
    Receives: $staff (20 per page), $roles (the four staff roles), $branches (all branches).
    Must keep: the GET filter form with fields role / branch_id / status (no @csrf on GET forms),
    and $staff->links('pagination::bootstrap-4') for the page numbers.
--}}
@extends('layouts.portal')

@section('title', 'Staff')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Staff</h1>
            <p class="page-subtitle">{{ $staff->total() }} {{ Str::plural('staff member', $staff->total()) }} found</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.staff.create') }}" class="btn btn-primary">Create staff</a>
        </div>
    </div>

    <div class="stack">
        <form method="GET" action="{{ route('admin.staff.index') }}" class="card">
            <div class="filter-bar">
                <div class="form-group">
                    <label class="form-label" for="role">Role</label>
                    <select name="role" id="role" class="form-control form-select">
                        <option value="">All roles</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->code }}" @selected(request('role') === $role->code)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="branch_id">Branch</label>
                    <select name="branch_id" id="branch_id" class="form-control form-select">
                        <option value="">All branches</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">Status</label>
                    <select name="status" id="status" class="form-control form-select">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>

                <div class="filter-bar-end page-actions">
                    <button type="submit" class="btn btn-sm">Filter</button>
                    <a href="{{ route('admin.staff.index') }}" class="text-link">Clear filters</a>
                </div>
            </div>
        </form>

        <section class="card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Staff code</th>
                            <th scope="col">Name</th>
                            <th scope="col">Phone</th>
                            <th scope="col">Role</th>
                            <th scope="col">Branch</th>
                            <th scope="col">Job title</th>
                            <th scope="col">Status</th>
                            <th scope="col">Last login</th>
                            <th scope="col" class="cell-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($staff as $member)
                            <tr>
                                <td class="text-mono">{{ $member->staffProfile->staff_code }}</td>
                                <td><b>{{ $member->name }}</b><small>{{ $member->email }}</small></td>
                                <td>{{ $member->phone }}</td>
                                <td>{{ $member->role->name }}</td>
                                <td>{{ $member->staffProfile->branch?->name ?? '—' }}</td>
                                <td>{{ $member->staffProfile->job_title }}</td>
                                <td>
                                    @if ($member->is_active)
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-neutral">Inactive</span>
                                    @endif
                                    @unless ($member->hasVerifiedEmail())
                                        <span class="badge badge-warning">Invite pending</span>
                                    @endunless
                                </td>
                                <td class="text-muted">{{ $member->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                                <td class="cell-end"><a href="{{ route('admin.staff.edit', $member) }}" class="btn btn-sm">Edit</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="empty-state">No staff match these filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($staff->hasPages())
            <div class="pg">
                <span>Showing {{ $staff->firstItem() }} to {{ $staff->lastItem() }} of {{ $staff->total() }}</span>
                {{ $staff->links('pagination::bootstrap-4') }}
            </div>
        @endif
    </div>
@endsection
