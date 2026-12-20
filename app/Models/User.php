<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'phone',
])]
#[Hidden(['password', 'remember_token'])]

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    const MFA_ROLES = ['system_admin', 'branch_manager'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'mfa_enabled' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    protected $attributes = [
        'is_active' => true,
    ];

    const STAFF_ROLES = ['system_admin', 'branch_manager', 'property_specialist', 'receptionist'];

    public function hasRole(string ...$codes): bool
    {
        return in_array($this->role?->code, $codes, true);
    }

    public function isStaff(): bool
    {
        return $this->hasRole(...self::STAFF_ROLES);
    }

    /** Home branch of a staff member; null for administrators, owners and clients. */
    public function branchId(): ?int
    {
        return $this->staffProfile?->branch_id;
    }

    /** Leases waiting for this user's signature. */
    public function leasesToSign()
    {
        return Lease::where('status', 'pending_signature')
            ->where(fn ($q) => $q->where('client_user_id', $this->id)->orWhere('owner_user_id', $this->id))
            ->whereDoesntHave('signatures', fn ($q) => $q->where('signed_by_user_id', $this->id));
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'client_user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function clientLeases(): HasMany
    {
        return $this->hasMany(Lease::class, 'client_user_id');
    }

    public function clientProfile(): HasOne
    {
        return $this->hasOne(ClientProfile::class, 'user_id');
    }

    public function dashboardRoute(): string
    {
        return match ($this->role?->code) {
            'system_admin' => 'admin.dashboard',
            'branch_manager' => 'manager.dashboard',
            'property_specialist', 'receptionist' => 'staff.dashboard',
            'owner' => 'owner.dashboard',
            'client' => 'client.dashboard',
            default => abort(403, 'Your account does not have a valid role.'),
        };
    }

    public function hasVerifiedPhone()
    {
        return $this->phone_verified_at !== null;
    }

    public function loggedViewings(): HasMany
    {
        return $this->hasMany(Viewing::class, 'logged_by_user_id');
    }

    public function messageThreads(): BelongsToMany
    {
        return $this->belongsToMany(MessageThread::class, 'thread_participants', 'user_id', 'thread_id')
            ->withPivot('last_read_at')
            ->withTimestamps();
    }

    public function oneTimeCodes(): HasMany
    {
        return $this->hasMany(OneTimeCode::class);
    }

    public function ownedProperties(): HasMany
    {
        return $this->hasMany(Property::class, 'owner_user_id');
    }

    public function ownerLeases(): HasMany
    {
        return $this->hasMany(Lease::class, 'owner_user_id');
    }

    public function ownerProfile(): HasOne
    {
        return $this->hasOne(OwnerProfile::class, 'user_id');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class, 'owner_user_id');
    }

    public function reviewedApplications(): HasMany
    {
        return $this->hasMany(Application::class, 'reviewed_by_user_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function requiresMfa()
    {
        return in_array($this->role?->code, self::MFA_ROLES, true) || $this->mfa_enabled;
    }

    public function routeNotificationForSms()
    {
        return $this->phone ? '960'.$this->phone : null;
    }

    public function scheduledViewings(): HasMany
    {
        return $this->hasMany(Viewing::class, 'scheduled_by_user_id');
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class, 'user_id');
    }

    public function trustedDevices(): HasMany
    {
        return $this->hasMany(TrustedDevice::class);
    }

    public function recordedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'recorded_by_user_id');
    }

    public function verifiedProperties(): HasMany
    {
        return $this->hasMany(Property::class, 'verified_by_user_id');
    }

    public function executedLeases(): HasMany
    {
        return $this->hasMany(Lease::class, 'executed_by_user_id');
    }

    public function viewings(): HasMany
    {
        return $this->hasMany(Viewing::class, 'client_user_id');
    }
}
