{{-- Front desk inquiry log. Receives $inquiries (open first) and $specialists [id => name] in the same branch. --}}
@extends('layouts.app')

@section('title', 'Inquiries')

@section('content')
    <x-page-header title="Inquiries" />

    {{-- The form stays closed until it is needed; it opens by itself when it comes back with errors. --}}
    <details class="add" @if ($errors->any()) open @endif>
        <summary class="btn btn-primary">Log an inquiry</summary>
        <x-card as="form" method="POST" :action="route('staff.inquiries.store')" class="card-medium">
            @csrf
            <div class="stack">
                <x-select name="channel" label="How they got in touch" :options="['walk_in' => 'Walk-in', 'phone' => 'Phone', 'email' => 'Email']" required />
                <x-field name="contact_name" label="Name" maxlength="120" required />
                <x-field name="contact_phone" label="Phone (optional)" maxlength="20" />
                <x-field name="subject" label="Subject" maxlength="150" required />
                <x-textarea name="details" label="Notes (optional)" maxlength="2000" />
            </div>
            <x-slot:footer>
                <button type="submit" class="btn btn-primary">Log inquiry</button>
            </x-slot:footer>
        </x-card>
    </details>

    <div class="stack mt">
        <x-card flush>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Inquiry</th>
                            <th scope="col">From</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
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
                                <td><div class="row-actions">
                                    @if ($inquiry->status === 'open')
                                        <x-action-panel :id="'route-'.$inquiry->id" label="Route or close">
                                            <form method="POST" action="{{ route('staff.inquiries.route', $inquiry) }}">
                                                @csrf
                                                <label class="form-label" for="route-to-{{ $inquiry->id }}">Send to a specialist</label>
                                                <select id="route-to-{{ $inquiry->id }}" name="assigned_to_user_id" class="form-control form-select" aria-label="Specialist" required>
                                                    <option value="">Send to a specialist</option>
                                                    @foreach ($specialists as $id => $name)
                                                        <option value="{{ $id }}">{{ $name }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="panel-actions">
                                                    <button type="submit" class="btn btn-sm btn-primary">Route</button>
                                                </div>
                                            </form>
                                            <form method="POST" action="{{ route('staff.inquiries.close', $inquiry) }}" class="panel-foot">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-link text-link-sm">Close without a ticket</button>
                                            </form>
                                        </x-action-panel>
                                    @endif
                                </div></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-state">No inquiries logged.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{ $inquiries->links('pagination::bootstrap-4') }}
    </div>
@endsection
