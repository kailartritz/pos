<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Models\ListItem;
use App\Models\Location;
use App\Models\Restaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * A restaurant's locations: the list (a grid), the Add a location page and each location's own page,
 * which edits it. The routes check that the user may edit the restaurant and that the location belongs to it.
 */
class LocationController extends Controller
{
    public function index(Restaurant $restaurant): View
    {
        return view('restaurants.locations.index', [
            'restaurant' => $restaurant,
        ]);
    }

    public function create(Restaurant $restaurant): View
    {
        return view('restaurants.locations.create', [
            'restaurant' => $restaurant,
            'areas' => $restaurant->areas()->pluck('name', 'id'),
            'types' => ListItem::choices(ListItem::LocationTypes),
        ]);
    }

    /**
     * The new location goes after the restaurant's other locations.
     */
    public function store(StoreLocationRequest $request, Restaurant $restaurant): RedirectResponse
    {
        Location::create($this->details($request));

        return redirect()->route('restaurants.locations.index', $restaurant);
    }

    public function show(Restaurant $restaurant, Location $location): View
    {
        return view('restaurants.locations.show', [
            'restaurant' => $restaurant,
            'location' => $location,
            'areas' => $restaurant->areas()->pluck('name', 'id'),
            'types' => ListItem::choices(ListItem::LocationTypes, $location->location_type_id),
        ]);
    }

    /**
     * Moving a location to another area keeps its place in the restaurant's order.
     */
    public function update(UpdateLocationRequest $request, Restaurant $restaurant, Location $location): RedirectResponse
    {
        $location->update($this->details($request));

        return redirect()->route('restaurants.locations.index', $restaurant);
    }

    /**
     * @return array{area_id: string, location_type_id: string, name: string, seats: int, is_active: bool}
     */
    private function details(StoreLocationRequest $request): array
    {
        return [
            'area_id' => $request->validated('area_id'),
            'location_type_id' => $request->validated('location_type_id'),
            'name' => $request->validated('name'),
            'seats' => (int) $request->validated('seats'),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
