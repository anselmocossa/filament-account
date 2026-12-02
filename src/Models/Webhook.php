<?php

namespace Filament\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * An address of the person's that receives a signed POST for each event it
 * subscribes to. events null = every event the person may see.
 *
 * @property string $url
 * @property string|null $description
 * @property array<int, string>|null $events
 * @property string $secret
 * @property bool $is_active
 * @property string|null $paused_reason manual|failures
 * @property int $consecutive_failures
 * @property Carbon|null $last_delivery_at
 * @property int|null $last_status
 */
class Webhook extends Model
{
    protected $table = 'account_webhooks';

    protected $guarded = [];

    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return [
            'events' => 'array',
            'secret' => 'encrypted',
            'is_active' => 'boolean',
            'consecutive_failures' => 'integer',
            'last_delivery_at' => 'datetime',
            'last_status' => 'integer',
        ];
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<WebhookDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    public function listensTo(string $event): bool
    {
        return $this->events === null || in_array($event, $this->events, true);
    }

    public function host(): string
    {
        return (string) (parse_url($this->url, PHP_URL_HOST) ?: $this->url);
    }
}
