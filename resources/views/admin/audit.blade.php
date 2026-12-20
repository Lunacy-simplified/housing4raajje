{{-- Audit log: who did what, newest first. Receives $entries (30 per page) and $action (the current filter). --}}
@extends('layouts.app')

@section('title', 'Audit log')

@section('content')
    <x-page-header title="Audit log" />

    <div class="stack">
        <x-card as="form" method="GET" :action="route('admin.audit.index')" flush>
            <div class="filter-bar">
                <x-field name="action" label="Action starts with" :value="$action" placeholder="lease, payment, property..." />
                <div class="filter-bar-end page-actions">
                    <x-search-button>Filter</x-search-button>
                    <a href="{{ route('admin.audit.index') }}" class="text-link">Clear</a>
                </div>
            </div>
        </x-card>

        <x-card flush>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">When</th>
                            <th scope="col">Who</th>
                            <th scope="col">Action</th>
                            <th scope="col">Record</th>
                            <th scope="col">Change</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($entries as $entry)
                            <tr>
                                <td class="text-muted">{{ $entry->created_at->format('j M Y, g:i a') }}</td>
                                <td>{{ $entry->user?->name ?? 'System' }}<small>{{ $entry->ip_address }}</small></td>
                                <td class="text-mono">{{ $entry->action }}</td>
                                <td class="text-mono">{{ $entry->table_name }} #{{ $entry->record_id }}</td>
                                <td class="text-mono">{{ $entry->new_values ? json_encode($entry->new_values) : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty-state">No entries.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{ $entries->links('pagination::bootstrap-4') }}
    </div>
@endsection
