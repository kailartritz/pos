<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The restaurant list is the Dashboard\RestaurantsGrid Livewire component; a user without
     * restaurants sees an invitation to create one instead.
     */
    public function index(Request $request): View
    {
        return view('dashboard', [
            'hasRestaurants' => $request->user()->restaurants()->exists(),
        ]);
    }
}
