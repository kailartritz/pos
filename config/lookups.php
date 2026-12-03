<?php

use App\Support\Lookups\UsersLookup;

/*
|--------------------------------------------------------------------------
| Lookups
|--------------------------------------------------------------------------
|
| The searchable lists x-select-search can use, by name (GET /lookups/{name}).
| Each class extends App\Support\Lookups\Lookup.
|
*/

return [
    'users' => UsersLookup::class,
];
