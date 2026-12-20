{{-- "Escalate to manager" action. Pass $type (lease, application or maintenance) and $id. --}}
<x-action-panel :id="'escalate-'.$type.'-'.$id" label="Escalate" button="text-link text-link-sm">
    <form method="POST" action="{{ route('staff.escalations.store') }}">
        @csrf
        <input type="hidden" name="subject_type" value="{{ $type }}">
        <input type="hidden" name="subject_id" value="{{ $id }}">
        <label class="form-label" for="escalate-reason-{{ $type }}-{{ $id }}">Why does the manager need to step in?</label>
        <textarea id="escalate-reason-{{ $type }}-{{ $id }}" name="reason" class="form-control" rows="3" required maxlength="1000"></textarea>
        <div class="panel-actions">
            <button type="submit" class="btn btn-sm btn-primary">Escalate to manager</button>
        </div>
    </form>
</x-action-panel>
