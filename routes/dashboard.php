<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\RestaurantController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/my_account', [AccountController::class, 'show'])->name('account.show');
    Route::get('/restaurants/create', [RestaurantController::class, 'create'])->name('restaurants.create');
    Route::post('/restaurants', [RestaurantController::class, 'store'])->name('restaurants.store');
    Route::get('/restaurants/{restaurant}', [RestaurantController::class, 'show'])
        ->whereUuid('restaurant')
        ->can('view', 'restaurant')
        ->name('restaurants.show');
    Route::get('/restaurants/{restaurant}/edit', [RestaurantController::class, 'edit'])
        ->whereUuid('restaurant')
        ->can('update', 'restaurant')
        ->name('restaurants.edit');
    Route::put('/restaurants/{restaurant}', [RestaurantController::class, 'update'])
        ->whereUuid('restaurant')
        ->can('update', 'restaurant')
        ->name('restaurants.update');

    // A restaurant's areas. Only someone who may edit the restaurant may manage them, and an area
    // is only found through its own restaurant.
    Route::prefix('/restaurants/{restaurant}/areas')
        ->whereUuid(['restaurant', 'area'])
        ->middleware('can:update,restaurant')
        ->scopeBindings()
        ->name('restaurants.areas.')
        ->controller(AreaController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{area}', 'show')->name('show');
            Route::put('/{area}', 'update')->name('update');
        });

    // A restaurant's locations (tables, bar seats, ...), with the same checks as its areas.
    Route::prefix('/restaurants/{restaurant}/locations')
        ->whereUuid(['restaurant', 'location'])
        ->middleware('can:update,restaurant')
        ->scopeBindings()
        ->name('restaurants.locations.')
        ->controller(LocationController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{location}', 'show')->name('show');
            Route::put('/{location}', 'update')->name('update');
        });
});
