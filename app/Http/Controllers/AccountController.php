<?php

namespace App\Http\Controllers;

use App\Support\Constants;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.show', [
            'user' => $request->user(),
            'states' => Constants::US_STATES,
        ]);
    }
}
