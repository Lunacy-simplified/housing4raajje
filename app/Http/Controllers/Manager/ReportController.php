<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\User;
use App\Models\Viewing;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Branch report for one month: occupancy today, money collected and what each staff member handled. Also as CSV. */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        $month = $this->month($request);
        $report = $this->report($month);

        if ($request->query('format') === 'csv') {
            return $this->csv($month, $report);
        }

        return view('manager.report', $report + [
            'branch' => $request->user()->staffProfile->branch,
            'month' => $month,
        ]);
    }

    private function month(Request $request): Carbon
    {
        $value = $request->validate(['month' => ['nullable', 'date_format:Y-m', 'before_or_equal:'.now()->format('Y-m')]])['month'] ?? null;

        return $value ? Carbon::createFromFormat('Y-m-d', "{$value}-01")->startOfMonth() : now()->startOfMonth();
    }

    private function report(Carbon $month): array
    {
        $branch = $this->branchId();
        $inBranch = fn ($q) => $q->where('branch_id', $branch);
        $period = [$month->copy(), $month->copy()->endOfMonth()];

        $approved = Property::where('branch_id', $branch)->where('verification_status', 'approved');
        $live = (clone $approved)->count();
        $rented = (clone $approved)->where('availability_status', 'rented')->count();

        return [
            'today' => [
                'Live properties' => $live,
                'Rented' => $rented,
                'Occupancy' => $live ? round($rented / $live * 100).'%' : '—',
                'Properties to check' => Property::where('branch_id', $branch)->where('verification_status', 'pending')->count(),
                'Active leases' => Lease::where('status', 'active')->whereHas('property', $inBranch)->count(),
            ],
            'stats' => [
                'Rent collected (MVR)' => number_format(Payment::where('kind', 'rent')->whereBetween('received_on', $period)
                    ->whereHas('lease.property', $inBranch)->sum('amount'), 2),
                'Advances collected (MVR)' => number_format(Payment::where('kind', 'advance')->whereBetween('received_on', $period)
                    ->whereHas('lease.property', $inBranch)->sum('amount'), 2),
                'Viewings completed' => Viewing::where('status', 'completed')->whereBetween('logged_at', $period)->whereHas('property', $inBranch)->count(),
                'Leases signed off' => Lease::whereBetween('executed_at', $period)->whereHas('property', $inBranch)->count(),
            ],
            'staff' => User::whereHas('staffProfile', $inBranch)->with('role', 'staffProfile')
                ->withCount([
                    'verifiedProperties' => fn ($q) => $q->whereBetween('verified_at', $period),
                    'scheduledViewings' => fn ($q) => $q->whereBetween('scheduled_for', $period),
                    'loggedViewings' => fn ($q) => $q->where('status', 'completed')->whereBetween('logged_at', $period),
                    'executedLeases' => fn ($q) => $q->whereBetween('executed_at', $period),
                    'recordedPayments' => fn ($q) => $q->whereBetween('received_on', $period),
                ])->orderBy('name')->get(),
        ];
    }

    private function csv(Carbon $month, array $report)
    {
        $name = 'branch-report-'.$month->format('Y-m').'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            foreach ($report['today'] + $report['stats'] as $label => $value) {
                fputcsv($out, [$label, $value]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Staff member', 'Staff code', 'Role', 'Properties approved', 'Viewings booked', 'Viewings logged', 'Leases executed', 'Payments recorded']);
            foreach ($report['staff'] as $member) {
                fputcsv($out, [
                    $member->name, $member->staffProfile->staff_code, $member->role->name,
                    $member->verified_properties_count, $member->scheduled_viewings_count, $member->logged_viewings_count,
                    $member->executed_leases_count, $member->recorded_payments_count,
                ]);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }
}
