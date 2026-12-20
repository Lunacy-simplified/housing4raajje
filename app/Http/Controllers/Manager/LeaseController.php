<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Lease;
use App\Notifications\Notice;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The manager corrects the money terms of a running lease. Each change is audited and both sides are told why. */
class LeaseController extends Controller
{
    public function amend(Request $request, Lease $lease)
    {
        $this->inBranch($lease->property->branch_id);
        abort_unless($lease->status === 'active', 403);

        $data = $request->validate([
            'monthly_rent' => ['required', 'numeric', 'min:1', 'max:9999999'],
            'advance_amount' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'payment_method_id' => ['required', Rule::exists('payment_methods', 'id')->where('is_active', true)],
            'reason' => ['required', 'string', 'max:500'],
        ], ['reason.required' => 'Say why the lease is changing. The client and owner will see it.']);

        $fields = ['monthly_rent', 'advance_amount', 'payment_method_id'];
        $before = $lease->only($fields);
        $lease->fill(collect($data)->only($fields)->all());

        if (! $lease->isDirty()) {
            return back()->with('status', 'Nothing changed.');
        }

        $lease->save();
        Audit::log('lease.amend', $lease, $before, $lease->only($fields) + ['reason' => $data['reason']]);
        Notice::to(
            [$lease->client, $lease->owner],
            "Lease {$lease->reference} was changed by the branch manager",
            'Rent is now MVR '.number_format($lease->monthly_rent, 2).'. '.$data['reason'],
            route('leases.show', $lease)
        );

        return back()->with('status', "Lease {$lease->reference} amended. The client and owner were told.");
    }
}
