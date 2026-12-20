<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Inquiry;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Payout;
use App\Models\Property;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Viewing;
use App\Support\WorkQueues;
use Illuminate\Http\Request;

/**
 * Each role's home page: what to do next, what is new, and the role's own things (a client's home and what is
 * coming up, an owner's properties, the staff work queues).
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
            'properties' => $user->ownedProperties()->with(['photos', 'district', 'leases' => fn ($q) => $q->where('status', 'active')->with('client')])
                ->orderByRaw("verification_status = 'approved' desc")->latest('updated_at')->limit(6)->get(),
            'propertyCount' => $properties->count(),
            'waiting' => (float) $user->payouts()->where('status', 'pending')->sum('net_amount'),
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
        if (! $user->clientProfile?->max_monthly_rent) {
            $steps[] = ['Set your budget and where you want to live, and we will tell you when a matching home is listed.', route('profile.edit'), 'Set preferences'];
        }
        if (! $user->applications()->exists()) {
            $steps[] = ['Find a home: search by area, rooms and budget.', route('client.properties.index'), 'Search homes'];
        }

        // What is coming up, with the details that matter: when, where, and where it stands.
        $upcoming = collect();
        foreach ($user->viewings()->whereIn('status', ['requested', 'scheduled'])->where(fn ($q) => $q->whereNull('scheduled_for')->orWhere('scheduled_for', '>', now()))
            ->with('property.district')->orderByRaw('scheduled_for is null')->orderBy('scheduled_for')->get() as $viewing) {
            $upcoming->push(['Viewing · '.$viewing->property->house_name,
                $viewing->scheduled_for ? $viewing->scheduled_for->format('D j M, g:i a').' · '.$viewing->property->district->name : 'Asked '.$viewing->requested_at->diffForHumans().', waiting for a time',
                route('client.viewings.index')]);
        }
        foreach ($user->applications()->whereIn('status', ['submitted', 'under_review', 'approved'])->whereDoesntHave('lease')->with('property')->latest('submitted_at')->get() as $application) {
            $upcoming->push(['Application · '.$application->property->house_name,
                $application->status === 'approved' ? 'Approved. The branch is preparing your lease.' : 'Sent '.$application->submitted_at?->format('j M').', with the branch',
                route('client.applications.index')]);
        }

        return $this->page('Client', $steps, [
            'leases' => $user->clientLeases()->where('status', 'active')->with('property.photos', 'property.district')->get(),
            'upcoming' => $upcoming,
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

        // Each queue with the items that have waited longest, so the dashboard says what, not only how many.
        $oldest = $this->oldestWaiting($request->user());

        return $this->page('Staff', [], [
            'work' => collect($tiles)->filter(fn ($tile, $key) => isset($queues[$key]))
                ->map(fn ($tile, $key) => [$tile[0], $queues[$key], route($tile[1]), $queues[$key] ? $oldest[$key]() : []])->values()->all(),
        ]);
    }

    /** Per queue, a callback returning its three oldest items as [title, detail, link]. Same scoping as WorkQueues. */
    private function oldestWaiting(User $user): array
    {
        $branch = $user->branchId();
        $inBranch = fn ($q) => $q->where('branch_id', $branch);
        $since = fn ($date) => $date ? 'waiting '.$date->diffForHumans(null, true) : null;
        $join = fn (?string ...$parts) => implode(' · ', array_filter($parts));
        $rows = fn ($items, $map) => $items->map($map)->map(fn ($row) => [$row[0], $row[1] ?? '', $row[2]])->all();

        return [
            'properties' => fn () => $rows(Property::with('district', 'owner')->where('branch_id', $branch)->where('verification_status', 'pending')->oldest('submitted_at')->limit(3)->get(),
                fn ($p) => [$p->house_name, $join($p->district->name, $p->owner->name, $since($p->submitted_at)), route('staff.properties.show', $p)]),
            'applications' => fn () => $rows(Application::with('client', 'property')->where('status', 'submitted')->whereHas('property', $inBranch)->oldest('submitted_at')->limit(3)->get(),
                fn ($a) => [$a->client->name.' for '.$a->property->house_name, $since($a->submitted_at), route('staff.applications.index')]),
            'viewings' => fn () => $rows(Viewing::with('client', 'property')->where('status', 'requested')->whereHas('property', $inBranch)->oldest('requested_at')->limit(3)->get(),
                fn ($v) => [$v->client->name.' to see '.$v->property->house_name, $since($v->requested_at), route('staff.viewings.index')]),
            'leases' => fn () => $rows(Lease::with('property')->where('status', 'pending_signature')->whereHas('property', $inBranch)->oldest()->limit(3)->get(),
                fn ($l) => [$l->reference.' · '.$l->property->house_name, $since($l->created_at), route('staff.leases.show', $l)]),
            'maintenance' => fn () => $rows(MaintenanceRequest::with('property')->whereNotIn('status', ['resolved', 'closed'])->whereHas('property', $inBranch)->oldest()->limit(3)->get(),
                fn ($m) => [ucfirst($m->category).' at '.$m->property->house_name, $join(ucfirst($m->priority).' priority', $since($m->created_at)), route('staff.maintenance.index')]),
            'inquiries' => fn () => $rows(Inquiry::where('branch_id', $branch)->where('status', 'open')->oldest()->limit(3)->get(),
                fn ($i) => [$i->subject, $join($i->contact_name, $since($i->created_at)), route('staff.inquiries.index')]),
            'tickets' => fn () => $rows(SupportTicket::where('assigned_to_user_id', $user->id)->whereIn('status', ['open', 'in_progress'])->oldest()->limit(3)->get(),
                fn ($t) => [$t->subject, $since($t->created_at), route('staff.tickets.index')]),
        ];
    }

    public function admin()
    {
        $count = fn (string ...$roles) => User::whereHas('role', fn ($q) => $q->whereIn('code', $roles))->count();

        return $this->page('Admin', [], ['work' => [
            ['Payouts to pay', Payout::where('status', 'pending')->count(), route('admin.payouts.index')],
            ['Staff accounts', $count(...User::STAFF_ROLES), route('admin.staff.index')],
            ['Owners', $count('owner'), route('admin.people.index', ['role' => 'owner'])],
            ['Clients', $count('client'), route('admin.people.index', ['role' => 'client'])],
            ['Audit entries today', AuditLog::whereDate('created_at', today())->count(), route('admin.audit.index')],
        ]]);
    }

    private function page(string $portal, array $steps, array $home)
    {
        return view('dashboard', [
            'portal' => $portal,
            'steps' => $steps,
            'news' => auth()->user()->unreadNotifications()->limit(5)->get(),
            ...$home,
        ]);
    }
}
