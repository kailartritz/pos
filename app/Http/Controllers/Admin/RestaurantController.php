<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateRestaurantRequest;
use App\Models\Restaurant;
use App\Support\Constants;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RestaurantController extends Controller
{
    /**
     * The restaurant list, including approval, is the RestaurantsGrid Livewire component.
     */
    public function index(): View
    {
        return view('admin.restaurants.index');
    }

    public function edit(Restaurant $restaurant): View
    {
        return view('admin.restaurants.edit', [
            'restaurant' => $restaurant,
            'states' => Constants::US_STATES,
        ]);
    }

    public function update(UpdateRestaurantRequest $request, Restaurant $restaurant): RedirectResponse
    {
        $restaurant->updateDetails($request->safe()->only([
            'name',
            'address',
            'city',
            'state',
            'zip',
            'website_url',
        ]), $request->file('logo'));

        return redirect()->route('admin.restaurants.index');
    }
}
