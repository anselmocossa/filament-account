<?php

namespace Filament\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * What the account area keeps about a Sanctum token that Sanctum does not:
 * the hint shown in the list, the permissions per resource, the allowed IPs.
 *
 * @property int $token_id
 * @property string|null $hint
 * @property array<string, string>|null $permissions
 * @property array<int, string>|null $allowed_ips
 * @property string|null $last_used_ip
 * @property Carbon|null $expiry_warned_at
 */
class ApiKey extends Model
{
    protected $table = 'account_api_keys';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'allowed_ips' => 'array',
            'expiry_warned_at' => 'datetime',
        ];
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<PersonalAccessToken, $this>
     */
    public function token(): BelongsTo
    {
        return $this->belongsTo(PersonalAccessToken::class, 'token_id');
    }
}
