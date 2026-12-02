<?php

namespace Filament\Account\Contracts;

use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\HasAvatar;

/**
 * Implement it on the user model together with the InteractsWithAccount
 * trait: Filament's two-step verification and the avatar then read and
 * write the account tables, with no new columns on users.
 */
interface HasAccount extends HasAppAuthentication, HasAppAuthenticationRecovery, HasAvatar, HasEmailAuthentication {}
