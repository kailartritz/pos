<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAreaRequest;
use App\Http\Requests\UpdateAreaRequest;
use App\Models\Area;
use App\Models\Restaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * A restaurant's areas: the list (a grid), the Add an area page and each area's own page, which edits it.
 * The routes check that the user may edit the restaurant and that the area belongs to it.
 */
class AreaController extends Controller
{
    public function index(Restaurant $restaurant): View
    {
        return view('restaurants.areas.index', [
            'restaurant' => $restaurant,
        ]);
    }

    public function create(Restaurant $restaurant): View
    {
        return view('restaurants.areas.create', [
            'restaurant' => $restaurant,
        ]);
    }

    /**
     * The new area goes after the restaurant's other areas.
     */
    public function store(StoreAreaRequest $request, Restaurant $restaurant): RedirectResponse
    {
        $restaurant->areas()->create([
            'name' => $request->validated('name'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('restaurants.areas.index', $restaurant);
    }

    public function show(Restaurant $restaurant, Area $area): View
    {
        return view('restaurants.areas.show', [
            'restaurant' => $restaurant,
            'area' => $area,
        ]);
    }

    public function update(UpdateAreaRequest $request, Restaurant $restaurant, Area $area): RedirectResponse
    {
        $area->update([
            'name' => $request->validated('name'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('restaurants.areas.index', $restaurant);
    }
}
