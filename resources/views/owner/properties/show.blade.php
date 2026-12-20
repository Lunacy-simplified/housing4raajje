{{--
    Property dashboard for its owner.
    Receives $property, $viewings (completed, newest first), $reasons [label => percent], $lease (active or null), $rentPaid.
    Viewing history never shows client names (brief 2B: anonymized timeline).
--}}
@extends('layouts.app')

@section('title', $property->reference)

@section('content')
    @php($editable = in_array($property->verification_status, ['draft', 'changes_requested'], true))

    <x-page-header :title="$property->house_name" :back="route('owner.properties.index')" back-label="My properties">
        <x-slot:tags>
            @if ($property->verification_status !== 'approved' || ! $property->availability_status)
                <x-pill :status="$property->verification_status" />
            @elseif ($property->availability_status !== 'available')
                <x-pill :status="$property->availability_status" />
            @endif
        </x-slot:tags>
        @if ($editable)
            <x-slot:actions>
                <a href="{{ route('owner.properties.edit', $property) }}" class="btn">Edit</a>
                <form method="POST" action="{{ route('owner.properties.submit', $property) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Submit for review</button>
                </form>
            </x-slot:actions>
        @endif
    </x-page-header>

    @include('partials.errors')

    <div class="layout-split">
        <div class="stack">
            <x-card title="Details">
                @include('partials.property-facts')
            </x-card>

            <x-card title="Photos">
                @if ($property->photos->isNotEmpty())
                    <div class="thumb-grid">
                        @foreach ($property->photos as $photo)
                            <div>
                                <img class="photo-placeholder" src="{{ route('photos.show', $photo) }}" alt="Photo of {{ $property->house_name }}" loading="lazy">
                                <form method="POST" action="{{ route('owner.properties.photos.destroy', [$property, $photo]) }}" class="mt">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-link text-link-sm">Remove</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
                <form method="POST" action="{{ route('owner.properties.photos.store', $property) }}" enctype="multipart/form-data" class="inline-actions mt">
                    @csrf
                    <input type="file" name="photos[]" accept="image/*" aria-label="Photos" class="form-control grow" multiple required>
                    <button type="submit" class="btn btn-sm">Add photos</button>
                </form>
                <p class="form-hint mt">Up to 6 photos, 4 MB each.</p>
                @foreach ($errors->get('photos*') as $messages)
                    <span class="form-error" role="alert">{{ $messages[0] }}</span>
                @endforeach
            </x-card>

            @if ($property->verification_status === 'approved')
                <x-card title="Viewing history" flush>
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">Viewing date</th>
                                    <th scope="col">Verified by staff</th>
                                    <th scope="col">Feedback</th>
                                    <th scope="col">Staff note</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($viewings as $viewing)
                                    <tr>
                                        <td>{{ ($viewing->scheduled_for ?? $viewing->logged_at)->format('j M Y') }}</td>
                                        <td>{{ $viewing->loggedBy->name }}</td>
                                        <td>{{ $viewing->feedbackCategory->label }}</td>
                                        <td>{{ $viewing->staff_note ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="empty-state">No completed viewings yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            @endif
        </div>

        @if ($property->verification_status === 'approved')
            <div class="stack">
                <x-card title="Availability">
                    @if ($property->availability_status === 'rented')
                        <p class="form-hint">Rented until the lease ends.</p>
                    @else
                        <form method="POST" action="{{ route('owner.properties.availability', $property) }}">
                            @csrf
                            @method('PATCH')
                            @if ($property->availability_status === 'available')
                                <input type="hidden" name="availability_status" value="under_maintenance">
                                <button type="submit" class="btn">Mark as under maintenance</button>
                            @else
                                <input type="hidden" name="availability_status" value="available">
                                <button type="submit" class="btn btn-primary">Mark as available</button>
                            @endif
                        </form>
                        <p class="form-hint mt">Under maintenance hides it from client searches.</p>
                    @endif
                </x-card>

                @if ($lease)
                    <x-card title="Current lease">
                        <dl class="detail-list">
                            <dt>Started</dt>
                            <dd>{{ $lease->start_date->format('j M Y') }}</dd>
                            <dt>Ends</dt>
                            <dd>{{ $lease->end_date->format('j M Y') }}</dd>
                            <dt>This month's rent</dt>
                            <dd>{{ $rentPaid ? 'Paid' : 'Not paid yet' }}</dd>
                        </dl>
                        <div class="mt">
                            <a href="{{ route('leases.show', $lease) }}" class="btn btn-sm">Open lease</a>
                        </div>
                    </x-card>
                @endif

                <x-card title="Viewings">
                    <div class="progress-label">
                        <span class="text-muted">Times staff showed this property</span>
                        <b class="price">{{ $viewings->count() }}</b>
                    </div>
                    @foreach ($reasons as $label => $percent)
                        <div class="mt">
                            <div class="progress-label"><span>{{ $label }}</span><span class="text-muted">{{ $percent }}%</span></div>
                            <div class="progress" role="img" aria-label="{{ $percent }}% of viewers: {{ $label }}"><span class="progress-bar" style="width: {{ $percent }}%"></span></div>
                        </div>
                    @endforeach
                </x-card>
            </div>
        @endif
    </div>
@endsection
