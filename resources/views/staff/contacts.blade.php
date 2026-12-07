{{-- Find an owner or client and correct their contact details. Receives $search and $contacts (empty until a search is made). --}}
@extends('layouts.app')

@section('title', 'Contacts')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Contacts</h1>
            <p class="page-subtitle">Search owners and clients by name, email or phone.</p>
        </div>
    </div>

    <div class="stack">
        <form method="GET" action="{{ route('staff.contacts.index') }}" class="card">
            <div class="filter-bar">
                <x-field name="q" label="Search" :value="$search" required />
                <div class="filter-bar-end">
                    <button type="submit" class="btn btn-sm">Search</button>
                </div>
            </div>
        </form>

        @include('partials.errors')

        @if ($search !== '')
            <section class="card">
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Account</th>
                                <th scope="col">Name and mobile number</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($contacts as $contact)
                                <tr>
                                    <td><b>{{ $contact->email }}</b><small>{{ $contact->role->name }}</small></td>
                                    <td>
                                        <form method="POST" action="{{ route('staff.contacts.update', $contact) }}" class="inline-actions">
                                            @csrf
                                            @method('PUT')
                                            <input name="name" class="form-control grow" value="{{ $contact->name }}" aria-label="Name" required maxlength="255">
                                            <input name="phone" class="form-control grow" value="{{ $contact->phone }}" aria-label="Mobile number" inputmode="numeric" required>
                                            <button type="submit" class="btn btn-sm">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="empty-state">Nobody matches "{{ $search }}".</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
