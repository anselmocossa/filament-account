<?php

namespace Filament\Account\Http\Controllers;

use Filament\Account\Account;
use Filament\Account\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The "This was not me" link of a security alert: ends every session of the
 * person, forgets the trusted devices and says what to do next.
 */
class NotMeController
{
    public function __invoke(Request $request, Activity $activity): Response
    {
        if ($activity->review !== 'not_me') {
            Account::reviewActivity($activity, wasMe: false);
        }

        return response()->view('filament-account::not-me', [
            'brand' => Account::brand(),
        ]);
    }
}
