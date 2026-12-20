<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Refreshes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'start_date',
    'term_months',
    'monthly_rent',
    'advance_amount',
    'payment_method_id',
])]
#[Refreshes(['reference', 'end_date'])]

class Lease extends Model
{
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'monthly_rent' => 'decimal:2',
            'advance_amount' => 'decimal:2',
            'executed_at' => 'datetime',
            'activated_at' => 'datetime',
            'terminated_at' => 'datetime',
        ];
    }

    /** Status in words when the code alone would mislead: an active lease that hasn't begun reads "Starts 1 Jan 2027". */
    public function statusLabel(): ?string
    {
        return $this->status === 'active' && $this->start_date->isFuture() ? 'Starts '.$this->start_date->format('j M Y') : null;
    }

    /** First month of the lease with no rent recorded, or null when every month is paid. */
    public function firstUnpaidMonth(): ?Carbon
    {
        $paid = $this->payments()->where('kind', 'rent')->pluck('period_month')->map->format('Y-m');

        for ($month = $this->start_date->copy()->startOfMonth(); $month <= $this->end_date; $month->addMonth()) {
            if (! $paid->contains($month->format('Y-m'))) {
                return $month;
            }
        }

        return null;
    }

    /** The unpaid month the client should be paying now; null before the lease starts or when rent is up to date. */
    public function rentDueMonth(): ?Carbon
    {
        if ($this->status !== 'active' || $this->start_date->isFuture()) {
            return null;
        }
        $month = $this->firstUnpaidMonth();

        return $month && $month <= now() ? $month : null;
    }

    /** Advance or deposit still to be paid, in MVR. */
    public function advanceOwed(): float
    {
        return max(0, (float) $this->advance_amount - (float) $this->payments()->where('kind', 'advance')->sum('amount'));
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_user_id');
    }

    public function executedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by_user_id');
    }

    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function renewalOf(): BelongsTo
    {
        return $this->belongsTo(Lease::class, 'renewal_of_lease_id');
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(Lease::class, 'renewal_of_lease_id');
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(LeaseSignature::class, 'lease_id');
    }
}
