<?php

use App\Http\Controllers\LookupController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';
require __DIR__.'/dashboard.php';
require __DIR__.'/admin.php';

Route::middleware(['auth', 'throttle:120,1'])->get('/lookups/{lookup}', LookupController::class)->name('lookups.show');

Route::middleware('auth')->get('/', function () {
    return redirect()->route('dashboard');
})->name('home');
