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
    <x-page-header :title="$user->name" :back="route('admin.staff.index')" back-label="Staff / Edit">
        <p class="page-subtitle text-mono">{{ $user->staffProfile->staff_code }}</p>
        @if (! $user->is_active || ! $user->hasVerifiedEmail())
            <x-slot:tags>
                @unless ($user->is_active)
                    <span class="badge badge-neutral">Inactive</span>
                @endunless
                @unless ($user->hasVerifiedEmail())
                    <span class="badge badge-warning">Invite pending</span>
                @endunless
            </x-slot:tags>
        @endif
    </x-page-header>

    @if ($errors->any())
        <x-alert tone="danger">Please fix the {{ Str::plural('error', $errors->count()) }} below.</x-alert>
    @endif

    <div class="layout-split">
        {{-- a) Details --}}
        <x-card as="form" :action="route('admin.staff.update', $user)" method="POST">
            @csrf
            @method('PUT')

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

            <x-slot:footer>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </x-slot:footer>
        </x-card>

        <div class="stack">
            {{-- c) Resend invite: only while the invite is pending --}}
            @if (!$user->hasVerifiedEmail())
                <x-card as="form" method="POST" :action="route('admin.staff.invite', $user)" title="Invitation pending">
                    @csrf
                    <p class="form-hint">Invite links last 24 hours.</p>
                    <x-slot:footer>
                        <button type="submit" class="btn btn-sm">Resend invite</button>
                    </x-slot:footer>
                </x-card>
            @endif

            {{-- b) Activate / deactivate --}}
            <x-card as="form" :action="route('admin.staff.status', $user)" method="POST" title="Account status">
                @csrf
                @method('PATCH')

                <input type="hidden" name="is_active" value="{{ $user->is_active ? '0' : '1' }}">

                @if ($user->is_active)
                    <p class="form-hint">Deactivating signs them out on their next click and blocks sign-in.</p>
                @endif
                @error('is_active')
                    <span class="form-error" role="alert">{{ $message }}</span>
                @enderror
                <x-slot:footer>
                    <button type="submit" @class(['btn', 'btn-danger' => $user->is_active, 'btn-sm' => !$user->is_active])>
                        {{ $user->is_active ? 'Deactivate account' : 'Activate account' }}
                    </button>
                </x-slot:footer>
            </x-card>

        </div>
    </div>
@endsection
