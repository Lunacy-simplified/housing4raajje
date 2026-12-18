{{-- Front desk inquiry log. Receives $inquiries (open first) and $specialists [id => name] in the same branch. --}}
@extends('layouts.app')

@section('title', 'Inquiries')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Inquiries</h1>
        </div>
    </div>

    {{-- The form stays closed until it is needed; it opens by itself when it comes back with errors. --}}
    <details class="add" @if ($errors->any()) open @endif>
        <summary class="btn btn-primary">Log an inquiry</summary>
        <form method="POST" action="{{ route('staff.inquiries.store') }}" class="card card-medium">
            @csrf
            <div class="card-body stack">
                <x-select name="channel" label="How they got in touch" :options="['walk_in' => 'Walk-in', 'phone' => 'Phone', 'email' => 'Email']" required />
                <x-field name="contact_name" label="Name" maxlength="120" required />
                <x-field name="contact_phone" label="Phone (optional)" maxlength="20" />
                <x-field name="subject" label="Subject" maxlength="150" required />
                <x-textarea name="details" label="Notes (optional)" maxlength="2000" />
            </div>
            <div class="form-footer">
                <button type="submit" class="btn btn-primary">Log inquiry</button>
            </div>
        </form>
    </details>

    <div class="stack mt">
        <section class="card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Inquiry</th>
                            <th scope="col">From</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($inquiries as $inquiry)
                            <tr>
                                <td><b>{{ $inquiry->subject }}</b><small>{{ $inquiry->details }}</small></td>
                                <td>
                                    {{ $inquiry->contact_name }}
                                    <small>{{ $inquiry->contact_phone }} · {{ str_replace('_', ' ', $inquiry->channel) }} · {{ $inquiry->created_at->diffForHumans() }}</small>
                                </td>
                                <td><x-pill :status="$inquiry->status" /></td>
                                <td>
                                    @if ($inquiry->status === 'open')
                                        <details>
                                            <summary class="text-link text-link-sm">Route or close</summary>
                                            <form method="POST" action="{{ route('staff.inquiries.route', $inquiry) }}" class="inline-actions mt">
                                                @csrf
                                                <select name="assigned_to_user_id" class="form-control form-select grow" aria-label="Specialist" required>
                                                    <option value="">Send to a specialist</option>
                                                    @foreach ($specialists as $id => $name)
                                                        <option value="{{ $id }}">{{ $name }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn btn-sm">Route</button>
                                            </form>
                                            <form method="POST" action="{{ route('staff.inquiries.close', $inquiry) }}" class="mt">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-link text-link-sm">Close without a ticket</button>
                                            </form>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-state">No inquiries logged.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{ $inquiries->links('pagination::bootstrap-4') }}
    </div>
@endsection
