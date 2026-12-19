<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PartResource;
use App\Models\Part;
use Illuminate\Http\Request;

/**
 * @group Favourites
 */
class FavouriteController extends Controller
{
    /**
     * My favourite parts
     *
     * Parts that are no longer offered are returned with "available": false.
     */
    public function index(Request $request)
    {
        return PartResource::collection($request->user()->favourites()->withTrashed()
            ->with(['merchant', 'category', 'photos'])->latest('favourites.created_at')->paginate(20));
    }

    /**
     * Add a favourite
     */
    public function store(Request $request, int $part)
    {
        $found = Part::query()->visible()->findOrFail($part);
        $request->user()->favourites()->syncWithoutDetaching([$found->id]);

        return response()->noContent();
    }

    /**
     * Remove a favourite
     */
    public function destroy(Request $request, int $part)
    {
        $request->user()->favourites()->detach($part);

        return response()->noContent();
    }
}
