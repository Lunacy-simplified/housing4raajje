<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Property;
use Illuminate\Http\Request;

/** The listing search shared by the public home page and the client portal. Only approved, available homes are found. */
class PropertySearch
{
    public const SORTS = ['price' => 'Lowest rent', 'newest' => 'Newest'];

    /** View data: the page of properties, the branch list for the location filter and the sort options. */
    public static function run(Request $request): array
    {
        $filters = $request->validate([
            'rooms' => ['nullable', 'integer', 'min:1', 'max:50'],
            'max_rent' => ['nullable', 'numeric', 'min:0'],
            'branch_id' => ['nullable', 'integer'],
            'sort' => ['nullable', 'in:'.implode(',', array_keys(self::SORTS))],
        ]);

        $properties = Property::where('verification_status', 'approved')
            ->where('availability_status', 'available')
            ->with('district', 'branch', 'photos')
            ->when($filters['rooms'] ?? null, fn ($q, $rooms) => $q->where('rooms', '>=', $rooms))
            ->when($filters['max_rent'] ?? null, fn ($q, $rent) => $q->where('monthly_rent', '<=', $rent))
            ->when($filters['branch_id'] ?? null, fn ($q, $branch) => $q->where('branch_id', $branch))
            ->when(($filters['sort'] ?? 'price') === 'newest', fn ($q) => $q->latest('verified_at'), fn ($q) => $q->orderBy('monthly_rent'))
            ->paginate(12)
            ->withQueryString();

        return [
            'properties' => $properties,
            'branches' => Branch::where('is_active', true)->orderBy('branch_no')->pluck('name', 'id'),
            'sorts' => self::SORTS,
        ];
    }
}
