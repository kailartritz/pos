<?php

namespace App\Http\Requests;

/**
 * Editing a restaurant checks the same fields as creating one.
 * A new logo is optional; leaving it empty keeps the current one.
 */
class UpdateRestaurantRequest extends StoreRestaurantRequest {}
