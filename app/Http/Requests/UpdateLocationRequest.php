<?php

namespace App\Http\Requests;

/**
 * Editing a location checks the same fields as adding one. Keeping the location's own name is allowed.
 */
class UpdateLocationRequest extends StoreLocationRequest {}
