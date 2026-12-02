<?php

namespace Filament\Account\Tests\Support;

use Filament\Account\Concerns\InteractsWithAccount;
use Filament\Account\Contracts\HasAccount;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A bare user for the feature tests, on a `users` table made in TestCase.
 */
class TestUser extends Authenticatable implements FilamentUser, HasAccount
{
    use HasApiTokens;
    use InteractsWithAccount;
    use Notifiable;

    protected $table = 'users';

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }
}
