{{-- Maintenance requests for the branch, open ones first. Receives $requests. --}}
@extends('layouts.app')

@section('title', 'Maintenance')

@section('content')
    <x-page-header title="Maintenance" />

    @include('partials.errors')

    <div class="stack">
        <x-card flush>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Property</th>
                            <th scope="col">Problem</th>
                            <th scope="col">Priority</th>
                            <th scope="col">Reported by</th>
                            <th scope="col">Handled by</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($requests as $request)
                            <tr>
                                <td><b>{{ $request->property->house_name }}</b><small class="text-mono">{{ $request->property->reference }}</small></td>
                                <td>
                                    <b>{{ ucfirst($request->category) }}</b><small>{{ $request->description }}</small>
                                    @if ($request->photo_path)
                                        <a class="text-link text-link-sm" href="{{ route('maintenance.photo', $request) }}" target="_blank">See photo</a>
                                    @endif
                                </td>
                                <td><x-pill :status="$request->priority" /></td>
                                <td>{{ $request->raisedBy->name }}<small>{{ $request->raisedBy->phone }} · {{ $request->created_at->diffForHumans() }}</small></td>
                                <td>{{ $request->assignedTo?->name ?? 'Nobody yet' }}@if ($request->staff_note)<small>{{ $request->staff_note }}</small>@endif</td>
                                <td>
                                    <x-pill :status="$request->status" />
                                    <div class="row-actions row-actions-start mt-sm">
                                    <x-action-panel :id="'update-'.$request->id" label="Update">
                                        <form method="POST" action="{{ route('staff.maintenance.update', $request) }}" class="stack-sm">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="form-control form-select" aria-label="Status">
                                                @foreach (App\Http\Controllers\Staff\MaintenanceController::STATUSES as $status)
                                                    <option value="{{ $status }}" @selected($request->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                                                @endforeach
                                            </select>
                                            <select name="assigned_to_user_id" class="form-control form-select" aria-label="Handled by">
                                                <option value="">Handled by: {{ $request->assignedTo ? $request->assignedTo->name : 'whoever updates it' }}</option>
                                                @foreach ($staff as $id => $name)
                                                    <option value="{{ $id }}" @selected($request->assigned_to_user_id === $id)>{{ $name }}</option>
                                                @endforeach
                                            </select>
                                            <input name="staff_note" class="form-control" placeholder="Note for the reporter, e.g. plumber comes Tuesday" aria-label="Note for the reporter" maxlength="1000">
                                            <div class="panel-actions">
                                                <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                            </div>
                                        </form>
                                    </x-action-panel>
                                    @include('partials.escalate', ['type' => 'maintenance', 'id' => $request->id])
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state">No maintenance requests.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{ $requests->links('pagination::bootstrap-4') }}
    </div>
@endsection
