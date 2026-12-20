<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'branch_no',
    'code',
    'name',
    'phone',
    'is_active',
])]

class Branch extends Model
{
    protected function casts(): array
    {
        return [
            'branch_no' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function districts(): HasMany
    {
        return $this->hasMany(District::class);
    }

    public function escalations(): HasMany
    {
        return $this->hasMany(Escalation::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function messageThreads(): HasMany
    {
        return $this->hasMany(MessageThread::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    /** Active staff of this branch with any of these roles, e.g. $branch->staff('property_specialist')->get(). */
    public function staff(string ...$roles)
    {
        return User::where('is_active', true)
            ->whereHas('role', fn ($q) => $q->whereIn('code', $roles))
            ->whereHas('staffProfile', fn ($q) => $q->where('branch_id', $this->id));
    }

    public function staffProfiles(): HasMany
    {
        return $this->hasMany(StaffProfile::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }
}
