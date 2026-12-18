{{--
    Master data. Receives $lists: type => [heading, column, items], and $branches [id => name].
    Items are switched off, never deleted, so old records still make sense.
--}}
@extends('layouts.app')

@section('title', 'Master data')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Master data</h1>
            <p class="page-subtitle">The lists other screens choose from. Switching an item off hides it from new records only.</p>
        </div>
    </div>

    @include('partials.errors')

    <div class="layout-grid-2">
        @foreach ($lists as $type => $list)
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">{{ $list['heading'] }}</h2>
                </div>

                <div class="item-list">
                    @foreach ($list['items'] as $item)
                        <form method="POST" action="{{ route('admin.lookups.toggle', [$type, $item->id]) }}" class="item-list-row is-centered">
                            @csrf
                            @method('PATCH')
                            <div class="item-list-body">
                                <span @class(['text-muted' => ! $item->is_active])>{{ $item->{$list['column']} }}</span>
                            </div>
                            <button type="submit" class="text-link text-link-sm">{{ $item->is_active ? 'Switch off' : 'Switch on' }}</button>
                        </form>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('admin.lookups.store', $type) }}" class="card-body">
                    @csrf
                    <div class="inline-actions">
                        <input name="{{ $list['column'] }}" class="form-control grow" placeholder="New name" aria-label="New name" required maxlength="60">
                        @if ($type === 'districts')
                            <select name="branch_id" class="form-control form-select grow" aria-label="Branch" required>
                                <option value="">Handled by which branch?</option>
                                @foreach ($branches as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        @elseif ($type === 'lease-terms')
                            <input type="number" name="months" class="form-control" min="1" max="120" placeholder="Months" aria-label="Months" required>
                        @elseif ($type === 'feedback-categories')
                            <label class="form-check">
                                <input type="checkbox" name="is_rejection" value="1" checked> Counts as a reason for not renting
                            </label>
                        @endif
                        <button type="submit" class="btn btn-sm">Add</button>
                    </div>
                </form>
            </section>
        @endforeach
    </div>
@endsection
