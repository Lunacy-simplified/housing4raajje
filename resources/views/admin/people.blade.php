{{-- Owners and clients for system administrators. Receives $people (20 per page). --}}
@extends('layouts.portal')

@section('title', 'Owners and clients')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Owners and clients</h1>
            <p class="page-subtitle">{{ $people->total() }} {{ Str::plural('account', $people->total()) }} found. A switched-off account can't sign in.</p>
        </div>
    </div>

    <div class="stack">
        <section class="card">
            <form method="GET" action="{{ route('admin.people.index') }}" class="filter-bar">
                <label class="visually-hidden" for="role">Type</label>
                <select name="role" id="role" class="form-control form-select">
                    <option value="">Owners and clients</option>
                    <option value="owner" @selected(request('role') === 'owner')>Owners</option>
                    <option value="client" @selected(request('role') === 'client')>Clients</option>
                </select>
                <label class="visually-hidden" for="q">Name, email or phone</label>
                <input name="q" id="q" class="form-control grow" value="{{ request('q') }}" placeholder="Name, email or phone">
                <button type="submit" class="btn btn-sm">Search</button>
                <a href="{{ route('admin.people.index') }}" class="text-link filter-bar-end">Clear</a>
            </form>

            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Type</th>
                            <th scope="col">Properties or leases</th>
                            <th scope="col">Status</th>
                            <th scope="col">Last sign-in</th>
                            <th scope="col" class="cell-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($people as $person)
                            <tr>
                                <td><b>{{ $person->name }}</b><small>{{ $person->email }} · {{ $person->phone }}</small></td>
                                <td>{{ $person->role->name }}</td>
                                <td>
                                    @if ($person->hasRole('owner'))
                                        {{ $person->owned_properties_count }} {{ Str::plural('property', $person->owned_properties_count) }}
                                    @else
                                        {{ $person->client_leases_count }} {{ Str::plural('lease', $person->client_leases_count) }}
                                    @endif
                                </td>
                                <td>
                                    @if ($person->is_active)
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-neutral">Switched off</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $person->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                                <td class="cell-end">
                                    <form method="POST" action="{{ route('admin.people.status', $person) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" @class(['btn btn-sm', 'btn-danger' => $person->is_active])>{{ $person->is_active ? 'Switch off' : 'Switch on' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state">Nobody matches.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{ $people->links('pagination::bootstrap-4') }}
    </div>
@endsection
