{{-- Global settings. Receives $settings. --}}
@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Settings</h1>
        </div>
    </div>

    @include('partials.errors')

    <div class="stack">
        <section class="card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Setting</th>
                            <th scope="col">Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($settings as $setting)
                            <tr>
                                <td><b>{{ $setting->label() }}</b><small>{{ $setting->description }}</small></td>
                                <td>
                                    <form method="POST" action="{{ route('admin.settings.update', $setting) }}" class="inline-actions">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="value" class="form-control" value="{{ $setting->value }}" min="0" max="365" step="0.01" aria-label="{{ $setting->label() }}" required>
                                        @if ($setting->unit())
                                            <span class="text-muted">{{ $setting->unit() }}</span>
                                        @endif
                                        <button type="submit" class="btn btn-sm">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
