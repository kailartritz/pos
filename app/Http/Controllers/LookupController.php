<?php

namespace App\Http\Controllers;

use App\Support\Lookups\Lookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    /**
     * Options matching the typed text, for x-select-search.
     */
    public function __invoke(Request $request, string $lookup): JsonResponse
    {
        $lookup = Lookup::named($lookup);

        abort_if($lookup === null, 404);
        abort_unless($lookup->authorize($request->user()), 403);

        $search = $request->query('search');

        return response()->json($lookup->find(is_string($search) ? mb_substr($search, 0, 100) : ''));
    }
}
