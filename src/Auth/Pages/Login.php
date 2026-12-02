<?php

namespace Filament\Account\Auth\Pages;

use Filament\Account\Auth\Concerns\TrustsDevices;
use Filament\Auth\Pages\Login as BaseLogin;

/**
 * Filament's login with trusted devices. A panel on Filament's own login
 * page gets this one; a panel with its own login adds the TrustsDevices trait.
 */
class Login extends BaseLogin
{
    use TrustsDevices;
}
