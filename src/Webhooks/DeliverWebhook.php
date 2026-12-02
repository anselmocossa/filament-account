<?php

namespace Filament\Account\Webhooks;

use Filament\Account\Account;
use Filament\Account\Models\Webhook;
use Filament\Account\Models\WebhookDelivery;
use Filament\Account\Pages\Webhooks;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/**
 * One attempt to deliver an event. A failed attempt schedules the next one
 * (growing wait) until "retries" are used; "pause_after" failures in a row
 * pause the webhook.
 */
class DeliverWebhook implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /**
     * Seconds to wait after the 1st, 2nd... failed attempt (about 8 hours in all).
     *
     * @var array<int, int>
     */
    public const BACKOFF = [60, 300, 900, 1800, 3600, 7200, 14400];

    public int $tries = 1;

    public function __construct(
        public int $deliveryId,
        public bool $force = false,
    ) {
        $this->onQueue(Account::option('webhooks.queue'));
    }

    public function handle(): void
    {
        $delivery = WebhookDelivery::query()->with('webhook')->find($this->deliveryId);
        $webhook = $delivery?->webhook;

        if ($delivery === null || $webhook === null) {
            return;
        }

        if ($delivery->status === WebhookDelivery::DELIVERED && ! $this->force) {
            return;
        }

        if (! $webhook->is_active && ! $this->force && ! $delivery->is_test) {
            $delivery->forceFill(['status' => WebhookDelivery::FAILED, 'next_attempt_at' => null])->save();

            return;
        }

        $sentAt = now();
        $result = WebhookSender::send($webhook->url, $webhook->secret, $delivery->event, $delivery->uuid, $delivery->payload, $sentAt->getTimestamp());

        $attempts = $delivery->attempts + 1;
        $retries = max(1, (int) Account::option('webhooks.retries', 8));

        $delivery->forceFill([
            'attempts' => $attempts,
            'response_status' => $result['status'],
            'response_body' => $result['body'],
            'duration_ms' => $result['ms'],
            'updated_at' => $sentAt,
        ]);

        $paused = false;

        if ($result['ok']) {
            $delivery->forceFill(['status' => WebhookDelivery::DELIVERED, 'delivered_at' => $sentAt, 'next_attempt_at' => null]);
        } else {
            $paused = ! $delivery->is_test && $this->countFailure($webhook);
            $final = $delivery->is_test || $paused || $attempts >= $retries;

            $delivery->forceFill([
                'status' => $final ? WebhookDelivery::FAILED : WebhookDelivery::PENDING,
                'next_attempt_at' => $final ? null : $sentAt->copy()->addSeconds(static::BACKOFF[min($attempts, count(static::BACKOFF)) - 1]),
            ]);
        }

        $delivery->save();

        $webhook->forceFill(['last_status' => $result['status'], 'last_delivery_at' => $sentAt]);

        if ($result['ok'] && ! $delivery->is_test) {
            $webhook->forceFill(['consecutive_failures' => 0]);
        }

        $webhook->save();

        if ($delivery->status === WebhookDelivery::PENDING) {
            static::dispatch($delivery->getKey())->delay($delivery->next_attempt_at);
        }
    }

    /**
     * Counts one more failure in a row and pauses the webhook at the limit.
     * Returns whether it was paused now.
     */
    protected function countFailure(Webhook $webhook): bool
    {
        $webhook->consecutive_failures++;

        if ($webhook->consecutive_failures < max(1, (int) Account::option('webhooks.pause_after', 15)) || ! $webhook->is_active) {
            return false;
        }

        $webhook->forceFill(['is_active' => false, 'paused_reason' => 'failures'])->save();

        $user = $webhook->user;

        if ($user instanceof Model) {
            Account::log($user, 'webhooks.paused_failures', ['host' => $webhook->host(), 'count' => $webhook->consecutive_failures]);

            if (method_exists($user, 'notify') && filled($user->getAttribute('email'))) {
                try {
                    $user->notify(WebhookPaused::for($webhook, $this->pageUrl()));
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        }

        return true;
    }

    protected function pageUrl(): ?string
    {
        try {
            return Webhooks::getUrl();
        } catch (Throwable) {
            return null;
        }
    }
}
