<?php

namespace Filament\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A code of "Sign in with a code", sent by e-mail.
 *
 * @property int $id
 * @property string $email
 * @property string $code_hash
 * @property int $attempts
 * @property Carbon $expires_at
 * @property Carbon|null $consumed_at
 * @property string|null $ip
 * @property string|null $user_agent
 * @property Carbon $created_at
 */
class LoginCode extends Model
{
    protected $table = 'account_login_codes';

    protected $guarded = [];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function matches(string $code): bool
    {
        return hash_equals($this->code_hash, hash('sha256', $code));
    }
}
