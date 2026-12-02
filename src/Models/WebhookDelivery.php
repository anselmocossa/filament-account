<?php

namespace Filament\Account\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One event sent (or being sent) to a webhook, with its last response.
 *
 * @property int $webhook_id
 * @property string $uuid
 * @property string $event
 * @property array<string, mixed> $payload
 * @property string $status pending|delivered|failed
 * @property int $attempts
 * @property int|null $response_status
 * @property string|null $response_body
 * @property int|null $duration_ms
 * @property bool $is_test
 * @property Carbon|null $next_attempt_at
 * @property Carbon|null $delivered_at
 */
class WebhookDelivery extends Model
{
    use HasUlids;

    public const PENDING = 'pending';

    public const DELIVERED = 'delivered';

    public const FAILED = 'failed';

    protected $table = 'account_webhook_deliveries';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempts' => 'integer',
            'response_status' => 'integer',
            'duration_ms' => 'integer',
            'is_test' => 'boolean',
            'next_attempt_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * @return BelongsTo<Webhook, $this>
     */
    public function webhook(): BelongsTo
    {
        return $this->belongsTo(Webhook::class);
    }
}
