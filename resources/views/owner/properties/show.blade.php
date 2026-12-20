{{--
    Property dashboard for its owner.
    Receives $property, $viewings (completed, newest first), $reasons [label => percent], $lease (active or null), $rentPaid.
    Viewing history never shows client names (brief 2B: anonymized timeline).
--}}
@extends('layouts.app')

@section('title', $property->reference)

@section('content')
    @php($editable = in_array($property->verification_status, ['draft', 'changes_requested'], true))

    <div class="page-header">
        <div>
            <a class="page-back" href="{{ route('owner.properties.index') }}">My properties</a>
            <h1 class="page-title">{{ $property->house_name }}</h1>
            <div class="page-tags">
                <x-pill :status="$property->verification_status" />
                @if ($property->availability_status)
                    <x-pill :status="$property->availability_status" />
                @endif
            </div>
        </div>
        @if ($editable)
            <div class="page-actions">
                <a href="{{ route('owner.properties.edit', $property) }}" class="btn">Edit</a>
                <form method="POST" action="{{ route('owner.properties.submit', $property) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Submit for review</button>
                </form>
            </div>
        @endif
    </div>

    @include('partials.errors')

    <div class="layout-split">
        <div class="stack">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Details</h2>
                </div>
                <div class="card-body">
                    @include('partials.property-facts')
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Photos</h2>
                </div>
                <div class="card-body">
                    @if ($property->photos->isNotEmpty())
                        <div class="thumb-grid">
                            @foreach ($property->photos as $photo)
                                <div>
                                    <img class="photo-placeholder" src="{{ route('photos.show', $photo) }}" alt="Photo of {{ $property->house_name }}">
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
                        <input type="file" name="photos[]" accept="image/*" aria-label="Photos" multiple required>
                        <button type="submit" class="btn btn-sm">Add photos</button>
                    </form>
                    <p class="form-hint mt">Up to 6 photos, 4 MB each. You can pick several at once.</p>
                    @foreach ($errors->get('photos*') as $messages)
                        <span class="form-error" role="alert">{{ $messages[0] }}</span>
                    @endforeach
                </div>
            </section>

            @if ($property->verification_status === 'approved')
                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Viewing history</h2>
                    </div>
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
                </section>
            @endif
        </div>

        @if ($property->verification_status === 'approved')
            <div class="stack">
                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Availability</h2>
                    </div>
                    <div class="card-body">
                        @if ($property->availability_status === 'rented')
                            <p class="form-hint">Rented. This changes back automatically when the lease ends.</p>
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
                    </div>
                </section>

                @if ($lease)
                    <section class="card">
                        <div class="card-header">
                            <h2 class="card-title">Current lease</h2>
                        </div>
                        <div class="card-body">
                            <dl class="detail-list">
                                <dt>Started</dt>
                                <dd>{{ $lease->start_date->format('j M Y') }}</dd>
                                <dt>Length</dt>
                                <dd>{{ $lease->term_months }} months</dd>
                                <dt>Ends</dt>
                                <dd>{{ $lease->end_date->format('j M Y') }}</dd>
                                <dt>This month's rent</dt>
                                <dd>{{ $rentPaid ? 'Paid' : 'Not paid yet' }}</dd>
                            </dl>
                            <div class="mt">
                                <a href="{{ route('leases.show', $lease) }}" class="btn btn-sm">Open lease</a>
                            </div>
                        </div>
                    </section>
                @endif

                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Viewings</h2>
                    </div>
                    <div class="card-body">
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
                        @if ($reasons->isEmpty())
                            <p class="form-hint mt">Reasons viewers gave for not choosing it will show here.</p>
                        @endif
                    </div>
                </section>
            </div>
        @endif
    </div>
@endsection
