<?php

namespace Filament\Account\Models;

use Filament\Account\Support\UserAgent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * One line of a person's own activity log. The text is not stored: it is
 * the translation of the event, filled with the properties.
 *
 * @property string $category access|security|profile|preferences|notifications|keys|webhooks|mcp
 * @property string $event
 * @property array<string, mixed>|null $properties
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $location
 * @property int|null $device_id
 * @property bool $is_suspicious
 * @property string|null $review me|not_me
 * @property Carbon|null $created_at
 */
class Activity extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'account_activities';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'is_suspicious' => 'boolean',
        ];
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * "Changed the password", "Created a webhook for erp.example.com"...
     * An event "webhooks.created" reads filament-account::webhooks.activity.created.
     */
    public function description(): string
    {
        [$file, $key] = array_pad(explode('.', $this->event, 2), 2, 'unknown');
        $properties = collect($this->properties ?? [])
            ->filter(fn (mixed $value): bool => is_scalar($value) || $value === null)
            ->map(fn (mixed $value): string => (string) $value)
            ->all();

        $line = "filament-account::{$file}.activity.{$key}";
        $text = __($line, $properties);

        return $text === $line ? $this->event : $text;
    }

    public function agent(): UserAgent
    {
        return UserAgent::parse($this->user_agent);
    }
}
