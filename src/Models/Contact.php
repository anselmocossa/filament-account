<?php

namespace Filament\Account\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * An extra e-mail address or phone number of a user. The users table keeps
 * the main e-mail; everything else lives here until verified and after.
 *
 * @property string $type email|phone
 * @property string $value
 * @property array<int, string>|null $purposes login|recovery|notifications
 * @property bool $is_primary
 * @property Carbon|null $verified_at
 * @property string|null $code
 * @property string|null $code_channel sms|whatsapp|mail
 * @property Carbon|null $code_sent_at
 * @property Carbon|null $code_expires_at
 * @property int $attempts
 */
class Contact extends Model
{
    public const EMAIL = 'email';

    public const PHONE = 'phone';

    protected $table = 'account_contacts';

    protected $guarded = [];

    protected $hidden = ['code'];

    protected function casts(): array
    {
        return [
            'purposes' => 'array',
            'is_primary' => 'boolean',
            'verified_at' => 'datetime',
            'code_sent_at' => 'datetime',
            'code_expires_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function servesFor(string $purpose): bool
    {
        return in_array($purpose, $this->purposes ?? [], true);
    }

    /**
     * @param  Builder<Contact>  $query
     */
    public function scopeVerified(Builder $query): void
    {
        $query->whereNotNull('verified_at');
    }

    /**
     * @param  Builder<Contact>  $query
     */
    public function scopePhones(Builder $query): void
    {
        $query->where('type', self::PHONE);
    }

    /**
     * @param  Builder<Contact>  $query
     */
    public function scopeEmails(Builder $query): void
    {
        $query->where('type', self::EMAIL);
    }

    /**
     * +258 84 ••• 4580: enough to recognise the number, not to read it out.
     */
    public function masked(): string
    {
        if ($this->type === self::EMAIL) {
            return $this->value;
        }

        $digits = preg_replace('/\D/', '', $this->value) ?? '';

        if (strlen($digits) < 7) {
            return $this->value;
        }

        $country = str_starts_with($this->value, '+') ? '+'.substr($digits, 0, strlen($digits) - 9).' ' : '';
        $local = substr($digits, -9);

        return trim($country.substr($local, 0, 2).' ••• '.substr($local, -4));
    }

    /**
     * "+258 84 312 4580": the country code, then the last 9 digits as 2-3-4.
     */
    public function formatted(): string
    {
        if ($this->type === self::EMAIL) {
            return $this->value;
        }

        $digits = preg_replace('/\D/', '', $this->value) ?? '';

        if (strlen($digits) < 9) {
            return $this->value;
        }

        $local = substr($digits, -9);
        $country = substr($digits, 0, -9);

        return trim(($country !== '' ? '+'.$country.' ' : '').substr($local, 0, 2).' '.substr($local, 2, 3).' '.substr($local, 5));
    }

    public function isPending(): bool
    {
        return $this->verified_at === null;
    }
}
