<?php

namespace App\Http\Controllers;

use App\Models\PropertyPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Property photos are kept on the private disk. Guests only see photos of homes listed for rent. */
class PhotoController extends Controller
{
    public function show(Request $request, PropertyPhoto $photo)
    {
        abort_unless($request->user() || $photo->property->isListed(), 404);
        abort_unless(Storage::disk('local')->exists($photo->file_path), 404);

        return response()->file(Storage::disk('local')->path($photo->file_path));
    }
}
