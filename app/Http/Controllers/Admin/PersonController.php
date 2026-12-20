<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Owners and clients: find an account and switch it off or on. Staff accounts have their own page. */
class PersonController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'role' => ['nullable', Rule::in(['owner', 'client'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['q'] ?? '');

        return view('admin.people', [
            'people' => User::whereHas('role', fn ($q) => $q->whereIn('code', isset($filters['role']) ? [$filters['role']] : ['owner', 'client']))
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")))
                ->with('role')->withCount('ownedProperties', 'clientLeases')
                ->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function status(Request $request, User $user)
    {
        abort_unless($user->hasRole('owner', 'client'), 404);

        $user->is_active = ! $user->is_active;
        $user->save();
        Audit::log('account.'.($user->is_active ? 'activate' : 'deactivate'), $user);

        return back()->with('status', "{$user->name} is now ".($user->is_active ? 'active.' : 'switched off and can no longer sign in.'));
    }
}
