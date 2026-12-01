<?php

use App\Http\Controllers\Admin\RestaurantController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'system.admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/restaurants', [RestaurantController::class, 'index'])->name('restaurants.index');
    Route::get('/restaurants/{restaurant}/edit', [RestaurantController::class, 'edit'])->whereUuid('restaurant')->name('restaurants.edit');
    Route::put('/restaurants/{restaurant}', [RestaurantController::class, 'update'])->whereUuid('restaurant')->name('restaurants.update');
    Route::post('/restaurants/approval', [RestaurantController::class, 'approval'])->name('restaurants.approval');
});
