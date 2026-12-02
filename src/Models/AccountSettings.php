<?php

namespace Filament\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * One row per user: what the account area keeps that the users table does not.
 *
 * @property array<string, mixed>|null $profile
 * @property array<string, mixed>|null $preferences
 * @property array<string, mixed>|null $notifications
 * @property string|null $app_authentication_secret
 * @property array<int, string>|null $app_authentication_recovery_codes
 * @property bool $has_email_authentication
 * @property bool $has_sms_authentication
 * @property Carbon|null $password_changed_at
 * @property Carbon|null $deletion_requested_at
 */
class AccountSettings extends Model
{
    protected $table = 'account_settings';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'has_email_authentication' => false,
        'has_sms_authentication' => false,
    ];

    protected $guarded = [];

    protected $hidden = ['app_authentication_secret', 'app_authentication_recovery_codes'];

    protected function casts(): array
    {
        return [
            'profile' => 'array',
            'preferences' => 'array',
            'notifications' => 'array',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
            'has_email_authentication' => 'boolean',
            'has_sms_authentication' => 'boolean',
            'password_changed_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
        ];
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Reads a dotted key from one of the JSON columns.
     */
    public function read(string $column, string $key, mixed $default = null): mixed
    {
        return Arr::get($this->{$column} ?? [], $key, $default);
    }

    /**
     * Writes a dotted key into one of the JSON columns and saves.
     */
    public function write(string $column, string $key, mixed $value): static
    {
        $data = $this->{$column} ?? [];
        Arr::set($data, $key, $value);
        $this->{$column} = $data;
        $this->save();

        return $this;
    }
}
