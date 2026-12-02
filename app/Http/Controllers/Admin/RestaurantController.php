<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateRestaurantRequest;
use App\Models\Restaurant;
use App\Support\Constants;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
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
        $restaurant->fill($request->safe()->only([
            'name',
            'address',
            'city',
            'state',
            'zip',
            'website_url',
        ]));

        $replacedLogoPath = null;

        if ($request->hasFile('logo')) {
            $replacedLogoPath = $restaurant->logo_path;
            $restaurant->logo_path = $request->file('logo')->store('restaurants/logos', 'public');
        }

        $restaurant->save();

        if ($replacedLogoPath !== null) {
            Storage::disk('public')->delete($replacedLogoPath);
        }

        return redirect()->route('admin.restaurants.index');
    }
}
