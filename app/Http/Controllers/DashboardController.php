<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Payout;
use App\Models\User;
use App\Support\WorkQueues;
use Illuminate\Http\Request;

/**
 * Each role's home page: what to do next, what is new, and a few counts that link to the list behind them.
 * A step is [what to do, link, button label].
 */
class DashboardController extends Controller
{
    public function owner(Request $request)
    {
        $user = $request->user();
        $properties = $user->ownedProperties()->get();
        $steps = [];

        if ($properties->isEmpty()) {
            $steps[] = ['List your first property. The branch checks it before clients can see it.', route('owner.properties.create'), 'Register a property'];
        }
        foreach ($properties->where('verification_status', 'draft') as $property) {
            $steps[] = ["{$property->house_name} is a draft. Add photos, then submit it for review.", route('owner.properties.show', $property), 'Open'];
        }
        foreach ($properties->where('verification_status', 'changes_requested') as $property) {
            $steps[] = ["The branch asked for changes to {$property->house_name}. Edit it and submit it again.", route('owner.properties.show', $property), 'Open'];
        }
        foreach ($user->leasesToSign()->with('property')->get() as $lease) {
            $steps[] = ["Sign lease {$lease->reference} for {$lease->property->house_name}.", route('leases.show', $lease), 'Read and sign'];
        }
        if ($properties->contains('verification_status', 'approved') && ! $user->ownerProfile?->bank_account_no) {
            $steps[] = ['Add your bank details so the branch can pay your rent out to you.', route('profile.edit'), 'Add bank details'];
        }

        return $this->page('Owner', $steps, [
            ['My properties', $properties->count(), route('owner.properties.index')],
            ['Active leases', $user->ownerLeases()->where('status', 'active')->count(), route('leases.index')],
            ['Leases to sign', $user->leasesToSign()->count(), route('leases.index')],
            ['Pending payouts', $user->payouts()->where('status', 'pending')->count(), route('owner.earnings.index')],
        ]);
    }

    public function client(Request $request)
    {
        $user = $request->user();
        $steps = [];

        foreach ($user->leasesToSign()->with('property')->get() as $lease) {
            $steps[] = ["Sign lease {$lease->reference} for {$lease->property->house_name}.", route('leases.show', $lease), 'Read and sign'];
        }
        foreach ($user->clientLeases()->where('status', 'active')->with('property.branch')->get() as $lease) {
            $where = "at the {$lease->property->branch->name} branch or by transfer, quoting {$lease->reference}";
            if ($lease->advanceOwed() > 0) {
                $steps[] = ['Pay the MVR '.number_format($lease->advanceOwed())." advance for {$lease->property->house_name} {$where}."
                    .($lease->start_date->isFuture() ? " Your lease starts on {$lease->start_date->format('j M Y')}." : ''), route('leases.show', $lease), 'Open lease'];
            } elseif ($lease->start_date->isFuture()) {
                $steps[] = ["Your lease for {$lease->property->house_name} starts on {$lease->start_date->format('j M Y')}. The first rent is due by the 5th of {$lease->start_date->format('F')}.", route('leases.show', $lease), 'Open lease'];
            } elseif ($month = $lease->rentDueMonth()) {
                $steps[] = ["Rent for {$month->format('F Y')} on {$lease->property->house_name} isn't recorded yet. Pay {$where}.", route('leases.show', $lease), 'Open lease'];
            }
        }
        foreach ($user->viewings()->where('status', 'scheduled')->where('scheduled_for', '>', now())->with('property')->get() as $viewing) {
            $steps[] = ["Viewing at {$viewing->property->house_name} on {$viewing->scheduled_for->format('j M Y, g:i a')}.", route('client.viewings.index'), 'Viewings'];
        }
        if (! $user->clientProfile?->max_monthly_rent) {
            $steps[] = ['Set your budget and where you want to live, and we will tell you when a matching home is listed.', route('profile.edit'), 'Set preferences'];
        }
        if (! $user->applications()->exists()) {
            $steps[] = ['Find a home: search by area, rooms and budget.', route('client.properties.index'), 'Search homes'];
        }

        return $this->page('Client', $steps, [
            ['Upcoming viewings', $user->viewings()->whereIn('status', ['requested', 'scheduled'])->count(), route('client.viewings.index')],
            ['Open applications', $user->applications()->where('status', 'submitted')->count(), route('client.applications.index')],
            ['Leases to sign', $user->leasesToSign()->count(), route('leases.index')],
            ['Active leases', $user->clientLeases()->where('status', 'active')->count(), route('leases.index')],
        ]);
    }

    /** Only the queues this staff member can act on: the front desk doesn't see property or application reviews. */
    public function staff(Request $request)
    {
        $this->branchId();   // 403 for staff without a branch
        $queues = WorkQueues::for($request->user());
        $tiles = [
            'properties' => ['Properties to check', 'staff.properties.index'],
            'applications' => ['Applications to review', 'staff.applications.index'],
            'viewings' => ['Viewings to book', 'staff.viewings.index'],
            'leases' => ['Leases awaiting signature', 'staff.leases.index'],
            'maintenance' => ['Open maintenance', 'staff.maintenance.index'],
            'inquiries' => ['Open inquiries', 'staff.inquiries.index'],
            'tickets' => ['My open tickets', 'staff.tickets.index'],
        ];

        return $this->page('Staff', [], collect($tiles)->filter(fn ($tile, $key) => isset($queues[$key]))
            ->map(fn ($tile, $key) => [$tile[0], $queues[$key], route($tile[1])])->values()->all());
    }

    public function admin()
    {
        $count = fn (string ...$roles) => User::whereHas('role', fn ($q) => $q->whereIn('code', $roles))->count();

        return $this->page('Admin', [], [
            ['Staff accounts', $count(...User::STAFF_ROLES), route('admin.staff.index')],
            ['Owners', $count('owner'), route('admin.people.index', ['role' => 'owner'])],
            ['Clients', $count('client'), route('admin.people.index', ['role' => 'client'])],
            ['Pending payouts', Payout::where('status', 'pending')->count(), route('admin.payouts.index')],
            ['Audit entries today', AuditLog::whereDate('created_at', today())->count(), route('admin.audit.index')],
        ]);
    }

    private function page(string $portal, array $steps, array $stats)
    {
        return view('dashboard', [
            'portal' => $portal,
            'steps' => $steps,
            'news' => auth()->user()->unreadNotifications()->limit(5)->get(),
            'stats' => $stats,
        ]);
    }
}
