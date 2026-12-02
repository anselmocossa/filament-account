<?php

namespace Filament\Account\Models;

use Filament\Account\Support\UserAgent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A signed-in session: one row per session id, kept up to date by the
 * TrackDevice middleware and ended when the person signs out or ends it.
 *
 * @property string $session_id
 * @property int|null $trusted_device_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $location
 * @property Carbon|null $last_active_at
 * @property Carbon|null $ended_at
 */
class Device extends Model
{
    protected $table = 'account_devices';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'last_active_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<TrustedDevice, $this>
     */
    public function trustedDevice(): BelongsTo
    {
        return $this->belongsTo(TrustedDevice::class);
    }

    /**
     * @param  Builder<Device>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('ended_at');
    }

    public function isCurrent(): bool
    {
        return session()->getId() === $this->session_id;
    }

    public function isTrusted(): bool
    {
        return $this->trustedDevice !== null && $this->trustedDevice->isValid();
    }

    public function isIdle(): bool
    {
        $days = (int) config('account.security.session_idle_days', 30);

        return $days > 0 && $this->last_active_at !== null && $this->last_active_at->lt(now()->subDays($days));
    }

    public function agent(): UserAgent
    {
        return UserAgent::parse($this->user_agent);
    }
}
