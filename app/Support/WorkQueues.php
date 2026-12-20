<?php

namespace App\Support;

use App\Models\Application;
use App\Models\Escalation;
use App\Models\Inquiry;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Property;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Viewing;

/**
 * What is waiting for someone: the numbers behind the menu badges and the dashboard tiles,
 * counted in one place so both always agree.
 */
class WorkQueues
{
    /** Counts keyed by menu item. Staff only see their own branch; a queue they can't act on is left out. */
    public static function for(User $user): array
    {
        return $user->isStaff() ? self::staff($user) : self::member($user);
    }

    private static function staff(User $user): array
    {
        if (! $branch = $user->branchId()) {
            return [];   // administrators
        }

        $inBranch = fn ($q) => $q->where('branch_id', $branch);
        $decides = $user->hasRole('property_specialist', 'branch_manager');

        return array_filter([
            'properties' => $decides ? Property::where('branch_id', $branch)->where('verification_status', 'pending')->count() : null,
            'applications' => $decides ? Application::where('status', 'submitted')->whereHas('property', $inBranch)->count() : null,
            'viewings' => Viewing::where('status', 'requested')->whereHas('property', $inBranch)->count(),
            'leases' => Lease::where('status', 'pending_signature')->whereHas('property', $inBranch)->count(),
            'maintenance' => MaintenanceRequest::whereNotIn('status', ['resolved', 'closed'])->whereHas('property', $inBranch)->count(),
            'inquiries' => Inquiry::where('branch_id', $branch)->where('status', 'open')->count(),
            'tickets' => SupportTicket::where('assigned_to_user_id', $user->id)->whereIn('status', ['open', 'in_progress'])->count(),
            'escalations' => $user->hasRole('branch_manager') ? Escalation::where('branch_id', $branch)->where('status', 'open')->count() : null,
        ], fn ($count) => $count !== null);
    }

    private static function member(User $user): array
    {
        return [
            'leases' => $user->leasesToSign()->count(),
            'messages' => self::unreadThreads($user)->count(),
        ];
    }

    /** Conversations with a message the user hasn't opened yet. */
    public static function unreadThreads(User $user)
    {
        return $user->messageThreads()
            ->where(fn ($q) => $q->whereNull('thread_participants.last_read_at')
                ->orWhereColumn('thread_participants.last_read_at', '<', 'message_threads.updated_at'));
    }
}
