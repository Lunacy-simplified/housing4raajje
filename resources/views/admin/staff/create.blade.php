{{--
    Create staff (GET /admin/staff/create, route "admin.staff.create"). Handoff doc section 5.
    Receives: $roles (code + name), $branches (active branches: id, name, branch_no).
    Must keep: POST to route('admin.staff.store'), @csrf, field names name / email / phone / role / branch_id / job_title / hired_on,
    the first branch option with value "" (required for system administrators). No password fields: staff get an invite email.
--}}
@extends('layouts.portal')

@section('title', 'Create staff')

@section('content')
    <div class="page-header">
        <div>
            <a class="page-back" href="{{ route('admin.staff.index') }}">Staff / Create</a>
            <h1 class="page-title">Create staff account</h1>
            <p class="page-subtitle">A staff code is made automatically. They get an invite email and choose their own password.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert"><span>Please fix the {{ Str::plural('error', $errors->count()) }} below.</span></div>
    @endif

    <form method="POST" action="{{ route('admin.staff.store') }}" class="card card-medium">
        @csrf

        <div class="card-header">
            <h2 class="card-title">Staff details</h2>
        </div>

        <div class="card-body">
            <div class="form-grid">
                <x-field name="name" label="Full name" :value="old('name')" required />
                <x-field name="email" label="Work email" type="email" :value="old('email')" required />

                <div class="form-group">
                    <label class="form-label" for="phone">Mobile number</label>
                    <div class="input-group">
                        <span class="input-group-prefix">+960</span>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" pattern="[79][0-9]{6}" maxlength="7" required inputmode="numeric"
                            class="form-control @error('phone') is-invalid @enderror" aria-describedby="phone-hint @error('phone') phone-error @enderror" @error('phone') aria-invalid="true" @enderror>
                    </div>
                    <span id="phone-hint" class="form-hint">7 digits, starting with 7 or 9</span>
                    @error('phone')
                        <span id="phone-error" class="form-error" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <x-select name="role" label="Role" :options="$roles->pluck('name', 'code')" :value="old('role')" placeholder="Select a role" required />

                <x-select name="branch_id" label="Branch" :options="$branches->mapWithKeys(fn ($branch) => [$branch->id => $branch->branch_no.' - '.$branch->name])" :value="old('branch_id')"
                    placeholder="No branch (system administrators only)" hint="Every role except System Administrator needs a branch." />

                <x-field name="job_title" label="Job title (optional)" :value="old('job_title')" maxlength="80" />
                <x-field name="hired_on" label="Hire date (optional)" type="date" :value="old('hired_on')" :max="date('Y-m-d')" />
            </div>
        </div>

        <div class="form-footer">
            <button type="submit" class="btn btn-primary">Create staff account</button>
            <a href="{{ route('admin.staff.index') }}" class="btn">Cancel</a>
        </div>
    </form>
@endsection
