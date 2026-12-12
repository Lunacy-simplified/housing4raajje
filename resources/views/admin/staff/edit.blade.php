{{--
    Edit staff (GET /admin/staff/{user}/edit, route "admin.staff.edit"). Handoff doc section 6.
    Receives: $user (with role, staffProfile, staffProfile.branch), $roles, $branches (active only).
    The page has separate forms. Must keep:
      a) details: POST + @method('PUT') to route('admin.staff.update', $user), same fields as create, old('field', current value)
      b) status:  POST + @method('PATCH') to route('admin.staff.status', $user), hidden is_active (0 or 1), errors on "is_active"
      c) invite:  POST to route('admin.staff.invite', $user), shown only while the invite is pending (email not verified)
    The staff code is shown as text only; it never changes.
--}}
@extends('layouts.portal')

@section('title', 'Edit ' . $user->name)

@section('content')
    <div class="page-header">
        <div>
            <a class="page-back" href="{{ route('admin.staff.index') }}">Staff / Edit</a>
            <h1 class="page-title">{{ $user->name }}</h1>
            <p class="page-subtitle"><span class="text-mono">{{ $user->staffProfile->staff_code }}</span> · {{ $user->role->name }} · {{ $user->staffProfile->branch?->name ?? 'No branch' }}</p>
        </div>
        <div class="page-actions">
            @if ($user->is_active)
                <span class="badge badge-success">Active</span>
            @else
                <span class="badge badge-neutral">Inactive</span>
            @endif
            @unless ($user->hasVerifiedEmail())
                <span class="badge badge-warning">Invite pending</span>
            @endunless
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert"><span>Please fix the {{ Str::plural('error', $errors->count()) }} below.</span></div>
    @endif

    <div class="layout-split">
        {{-- a) Details --}}
        <form action="{{ route('admin.staff.update', $user) }}" method="POST" class="card">
            @csrf
            @method('PUT')

            <div class="card-header">
                <h2 class="card-title">Details</h2>
            </div>

            <div class="card-body">
                <div class="form-grid">
                    <x-field name="name" label="Full name" :value="old('name', $user->name)" required />
                    <x-field name="email" label="Work email" type="email" :value="old('email', $user->email)" required
                        hint="Changing it resets their email verification." />

                    <div class="form-group">
                        <label class="form-label" for="phone">Mobile number</label>
                        <div class="input-group">
                            <span class="input-group-prefix">+960</span>
                            <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" required inputmode="numeric"
                                class="form-control @error('phone') is-invalid @enderror" aria-describedby="phone-hint @error('phone') phone-error @enderror" @error('phone') aria-invalid="true" @enderror>
                        </div>
                        <span id="phone-hint" class="form-hint">Changing it resets their phone verification.</span>
                        @error('phone')
                            <span id="phone-error" class="form-error" role="alert">{{ $message }}</span>
                        @enderror
                    </div>

                    <x-select name="role" label="Role" :options="$roles->pluck('name', 'code')" :value="old('role', $user->role->code)" required />
                    <x-select name="branch_id" label="Branch" :options="$branches->pluck('name', 'id')" :value="old('branch_id', $user->staffProfile->branch_id)" placeholder="No branch" />
                    <x-field name="job_title" label="Job title (optional)" :value="old('job_title', $user->staffProfile->job_title)" maxlength="80" />
                    <x-field name="hired_on" label="Hire date (optional)" type="date" :value="old('hired_on', optional($user->staffProfile->hired_on)->format('Y-m-d'))" />
                </div>
            </div>

            <div class="form-footer">
                <button type="submit" class="btn btn-primary">Save changes</button>
                <a href="{{ route('admin.staff.index') }}" class="btn">Back to staff list</a>
            </div>
        </form>

        <div class="stack">
            {{-- c) Resend invite: only while the invite is pending --}}
            @if (!$user->hasVerifiedEmail())
                <form method="POST" action="{{ route('admin.staff.invite', $user) }}" class="card">
                    @csrf
                    <div class="card-header">
                        <h2 class="card-title">Invitation pending</h2>
                    </div>
                    <div class="card-body">
                        <p class="form-hint">This staff member hasn't set up their account yet. Invite links last 24 hours.</p>
                    </div>
                    <div class="form-footer">
                        <button type="submit" class="btn btn-sm">Resend invite</button>
                    </div>
                </form>
            @endif

            {{-- b) Activate / deactivate --}}
            <form action="{{ route('admin.staff.status', $user) }}" method="POST" class="card">
                @csrf
                @method('PATCH')

                <input type="hidden" name="is_active" value="{{ $user->is_active ? '0' : '1' }}">

                <div class="card-header">
                    <h2 class="card-title">Account status</h2>
                </div>
                <div class="card-body">
                    <p class="form-hint">
                        Current status: <b>{{ $user->is_active ? 'Active' : 'Inactive' }}</b>.
                        @if ($user->is_active)
                            Deactivating signs them out on their next click and blocks sign-in.
                        @endif
                    </p>
                    @error('is_active')
                        <span class="form-error" role="alert">{{ $message }}</span>
                    @enderror
                </div>
                <div class="form-footer">
                    <button type="submit" @class(['btn', 'btn-danger' => $user->is_active, 'btn-sm' => !$user->is_active])>
                        {{ $user->is_active ? 'Deactivate account' : 'Activate account' }}
                    </button>
                </div>
            </form>

            <p class="form-hint">Passwords aren't changed here. Staff use "Forgot password?" on the sign-in page.</p>
        </div>
    </div>
@endsection
