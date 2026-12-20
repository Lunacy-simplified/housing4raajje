<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\LeaseTerm;
use App\Models\Property;
use App\Support\PropertySearch;
use Illuminate\Http\Request;

/** Property search: only approved, available listings are ever shown to clients. */
class PropertyController extends Controller
{
    public function index(Request $request)
    {
        return view('client.properties.index', PropertySearch::run($request));
    }

    public function show(Request $request, Property $property)
    {
        abort_unless($property->verification_status === 'approved', 404);

        $user = $request->user();

        return view('client.properties.show', [
            'property' => $property->load('district', 'branch', 'photos', 'owner'),
            'terms' => LeaseTerm::where('is_active', true)->orderBy('months')->pluck('label', 'id'),
            'viewing' => $user->viewings()->where('property_id', $property->id)->whereIn('status', ['requested', 'scheduled'])->first(),
            'threads' => $user->messageThreads()->where('property_id', $property->id)->latest('updated_at')->get(),
            'application' => $user->applications()->where('property_id', $property->id)->whereIn('status', ['draft', 'submitted', 'under_review'])->first(),
        ]);
    }
}
