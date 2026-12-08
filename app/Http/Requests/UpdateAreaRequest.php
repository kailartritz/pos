<?php

namespace App\Http\Requests;

/**
 * Editing an area checks the same fields as adding one. Keeping the area's own name is allowed.
 */
class UpdateAreaRequest extends StoreAreaRequest {}
