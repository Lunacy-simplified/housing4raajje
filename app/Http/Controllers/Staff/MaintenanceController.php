<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\MaintenanceRequest;
use App\Notifications\Notice;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MaintenanceController extends Controller
{
    const STATUSES = ['submitted', 'triaged', 'assigned', 'in_progress', 'resolved', 'closed'];

    public function index()
    {
        return view('staff.maintenance', [
            'staff' => $this->handlers()->pluck('name', 'id'),
            'requests' => MaintenanceRequest::whereHas('property', fn ($q) => $q->where('branch_id', $this->branchId()))
                ->with('property', 'raisedBy', 'assignedTo')
                ->orderByRaw("status in ('resolved', 'closed')")->latest()->paginate(20),
        ]);
    }

    /** Move a request along. Whoever picks it up becomes the person handling it. */
    public function update(Request $request, MaintenanceRequest $maintenance)
    {
        $this->inBranch($maintenance->property->branch_id);

        $data = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
            'assigned_to_user_id' => ['nullable', Rule::in($this->handlers()->pluck('id'))],
            'staff_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $maintenance->status = $data['status'];
        $maintenance->assigned_to_user_id = $data['assigned_to_user_id']
            ?? $maintenance->assigned_to_user_id
            ?? (in_array($data['status'], ['submitted', 'triaged'], true) ? null : $request->user()->id);
        if (filled($data['staff_note'] ?? null)) {
            $maintenance->staff_note = $data['staff_note'];
        }
        $maintenance->resolved_at = in_array($data['status'], ['resolved', 'closed'], true) ? ($maintenance->resolved_at ?? now()) : null;
        $maintenance->save();

        Notice::to(
            $maintenance->raisedBy,
            "Maintenance request for {$maintenance->property->reference} is now ".str_replace('_', ' ', $data['status']),
            filled($data['staff_note'] ?? null) ? $data['staff_note'] : str($maintenance->description)->limit(120),
            route('maintenance.index')
        );

        return back()->with('status', 'Maintenance request updated.');
    }

    /** Branch staff who can be put in charge of a repair. */
    private function handlers()
    {
        return Branch::findOrFail($this->branchId())->staff('property_specialist', 'receptionist', 'branch_manager')->orderBy('name');
    }
}
