<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Viewing;
use App\Notifications\Notice;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->validate([
            'status' => ['nullable', Rule::in(['submitted', 'approved', 'rejected', 'withdrawn'])],
        ])['status'] ?? 'submitted';

        $applications = Application::where('status', $status)
            ->whereHas('property', fn ($q) => $q->where('branch_id', $this->branchId()))
            ->with('property.district', 'client.clientProfile', 'leaseTerm', 'lease')
            ->oldest('submitted_at')->paginate(20)->withQueryString();

        return view('staff.applications', [
            'status' => $status,
            'applications' => $applications,
            // Each applicant's latest viewing of the property they applied for, keyed "property-client".
            'viewings' => Viewing::whereIn('property_id', $applications->pluck('property_id'))
                ->whereIn('client_user_id', $applications->pluck('client_user_id'))
                ->where('status', '!=', 'requested')->with('feedbackCategory')->latest('scheduled_for')->get()
                ->unique(fn ($v) => "{$v->property_id}-{$v->client_user_id}")->keyBy(fn ($v) => "{$v->property_id}-{$v->client_user_id}"),
        ]);
    }

    public function decide(Request $request, Application $application)
    {
        $this->inBranch($application->property->branch_id);
        abort_unless($application->status === 'submitted', 403);

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'decision_note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:1000'],
        ], ['decision_note.required_if' => 'Give the client a reason.']);

        $application->status = $data['decision'];
        $application->decision_note = $data['decision_note'] ?? null;
        $application->reviewed_at = now();
        $application->reviewed_by_user_id = $request->user()->id;
        $application->save();

        Audit::log('application.'.$data['decision'], $application);
        Notice::to(
            $application->client,
            "Application {$application->reference} was {$data['decision']}",
            $data['decision_note'] ?? 'The branch will prepare your lease next.',
            route('client.applications.index')
        );
        Notice::to(
            $application->property->owner,
            "Application for {$application->property->reference} was {$data['decision']}",
            $data['decision'] === 'approved'
                ? "{$application->client->name} was approved. You will be asked to sign the lease."
                : "{$application->client->name}'s application was not accepted.",
            route('owner.properties.show', $application->property)
        );

        if ($data['decision'] === 'approved') {
            return redirect()->route('staff.leases.create', $application)
                ->with('status', "Application {$application->reference} approved. Prepare the lease now, or come back to it from Applications.");
        }

        return back()->with('status', "Application {$application->reference} rejected and the client was told why.");
    }
}
