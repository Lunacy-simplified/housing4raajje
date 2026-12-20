<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Escalation;
use App\Notifications\Notice;
use App\Support\Audit;
use Illuminate\Http\Request;

class EscalationController extends Controller
{
    public function index()
    {
        return view('manager.escalations', [
            'escalations' => Escalation::where('branch_id', $this->branchId())
                ->with('raisedBy', 'resolvedBy', 'lease', 'application', 'maintenanceRequest.property')
                ->orderByRaw("status = 'resolved'")->latest()->paginate(20),
        ]);
    }

    public function resolve(Request $request, Escalation $escalation)
    {
        $this->inBranch($escalation->branch_id);
        abort_unless($escalation->status === 'open', 403);

        $data = $request->validate(['resolution' => ['required', 'string', 'max:1000']]);

        $escalation->status = 'resolved';
        $escalation->resolution = $data['resolution'];
        $escalation->resolved_by_user_id = $request->user()->id;
        $escalation->resolved_at = now();
        $escalation->save();

        Audit::log('escalation.resolve', $escalation);
        Notice::to($escalation->raisedBy, 'Your escalation was resolved', str($data['resolution'])->limit(120), route('staff.dashboard'));

        // The client and owner the dispute is about hear the decision too.
        $subject = $escalation->lease ?? $escalation->application ?? $escalation->maintenanceRequest;
        $client = $escalation->lease?->client ?? $escalation->application?->client ?? $escalation->maintenanceRequest?->raisedBy;
        Notice::to(
            [$client, $subject->property->owner],
            "The branch manager decided on {$subject->property->reference}",
            $data['resolution'],
            $escalation->lease ? route('leases.show', $escalation->lease) : null
        );

        return back()->with('status', 'Escalation resolved.');
    }
}
