<?php

namespace Filament\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A browser the person said to trust: it skips the two-step code until
 * trusted_until. The cookie keeps the plain token, this row its hash.
 *
 * @property string $token
 * @property string|null $user_agent
 * @property Carbon $trusted_until
 * @property Carbon|null $last_used_at
 */
class TrustedDevice extends Model
{
    protected $table = 'account_trusted_devices';

    protected $guarded = [];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'trusted_until' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    public function isValid(): bool
    {
        return $this->trusted_until->isFuture();
    }
}
