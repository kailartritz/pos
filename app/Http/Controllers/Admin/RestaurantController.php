<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RestaurantApprovalRequest;
use App\Http\Requests\UpdateRestaurantRequest;
use App\Models\Restaurant;
use App\Support\Constants;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RestaurantController extends Controller
{
    public function index(Request $request): View
    {
        $restaurants = Restaurant::query()
            ->with('createdBy')
            ->when($request->filled('name'), function ($query) use ($request): void {
                $query->where('name', 'like', '%'.$request->string('name').'%');
            })
            ->when($request->filled('city'), function ($query) use ($request): void {
                $query->where('city', 'like', '%'.$request->string('city').'%');
            })
            ->when($request->filled('state'), function ($query) use ($request): void {
                $query->where('state', $request->string('state')->toString());
            })
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('status', $request->string('status')->toString());
            })
            ->orderByRaw('case when status = ? then 0 else 1 end', [array_key_first(Constants::RESTAURANT_STATUS)])
            ->orderBy('name')
            ->get();

        return view('admin.restaurants.index', [
            'restaurants' => $restaurants,
            'states' => Constants::US_STATES,
            'statuses' => Constants::RESTAURANT_STATUS,
            'hasFilters' => $request->anyFilled(['name', 'city', 'state', 'status']),
            'pendingCount' => Restaurant::query()->where('status', array_key_first(Constants::RESTAURANT_STATUS))->count(),
        ]);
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

    /**
     * Approves pending restaurants, or disapproves (permanently erases) the selected ones and their logo files.
     */
    public function approval(RestaurantApprovalRequest $request): RedirectResponse
    {
        if ($request->isDisapproval()) {
            $restaurants = Restaurant::query()
                ->when(
                    $request->isForSelectedOnly(),
                    fn ($query) => $query->whereKey($request->validated('restaurants')),
                    fn ($query) => $query->where('status', array_key_first(Constants::RESTAURANT_STATUS)),
                )
                ->get();

            Restaurant::query()->whereKey($restaurants->modelKeys())->delete();
            Storage::disk('public')->delete($restaurants->pluck('logo_path')->filter()->all());

            return back()->with('status', trans_choice(':count restaurant disapproved and erased.|:count restaurants disapproved and erased.', $restaurants->count()));
        }

        $approvedCount = Restaurant::query()
            ->where('status', array_key_first(Constants::RESTAURANT_STATUS))
            ->when($request->isForSelectedOnly(), function ($query) use ($request): void {
                $query->whereKey($request->validated('restaurants'));
            })
            ->update([
                'status' => array_key_last(Constants::RESTAURANT_STATUS),
                'approved_at' => now(),
            ]);

        return back()->with('status', trans_choice(':count restaurant approved.|:count restaurants approved.', $approvedCount));
    }
}
