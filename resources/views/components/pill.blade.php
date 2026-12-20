{{-- Status label: always words, colour is a second cue. <x-pill :status="$lease->status" />; :label overrides the words. --}}
@props(['status', 'label' => null])
@php
    $tone = match ($status) {
        'approved', 'active', 'available', 'paid', 'completed', 'resolved', 'verified' => 'badge-success',
        'pending', 'submitted', 'requested', 'pending_signature', 'changes_requested', 'open',
        'triaged', 'assigned', 'in_progress', 'routed', 'under_maintenance', 'under_review', 'drafting' => 'badge-warning',
        'rented', 'scheduled' => 'badge-info',
        'rejected', 'declined', 'terminated', 'no_show', 'urgent', 'high' => 'badge-danger',
        default => 'badge-neutral',
    };
@endphp
<span class="badge {{ $tone }}">{{ $label ?? ucfirst(str_replace('_', ' ', $status)) }}</span>
