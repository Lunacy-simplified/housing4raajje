{{-- A client's viewings. Receives $viewings. --}}
@extends('layouts.app')

@section('title', 'Viewings')

@section('content')
    <x-page-header title="Viewings" />

    <div class="stack">
        <x-card flush>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Property</th>
                            <th scope="col">Booked for</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="cell-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($viewings as $viewing)
                            <tr>
                                <td>
                                    <a href="{{ route('client.properties.show', $viewing->property) }}"><b>{{ $viewing->property->house_name }}</b></a>
                                    <small>{{ $viewing->property->district->name }}</small>
                                </td>
                                <td>{{ $viewing->scheduled_for?->format('j M Y, g:i a') ?? '—' }}</td>
                                <td><x-pill :status="$viewing->status" /></td>
                                <td class="cell-end">
                                    @if (in_array($viewing->status, ['requested', 'scheduled'], true))
                                        <form method="POST" action="{{ route('client.viewings.cancel', $viewing) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-link text-link-sm">Cancel</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-state">No viewings yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
