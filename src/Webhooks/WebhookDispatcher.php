<?php

namespace Filament\Account\Webhooks;

use Closure;
use Filament\Account\Account;
use Filament\Account\Models\Webhook;
use Filament\Account\Models\WebhookDelivery;
use Illuminate\Database\Eloquent\Model;

/**
 * Sends events to the people's webhooks: Account::dispatchWebhook() lands here.
 */
class WebhookDispatcher
{
    /**
     * One delivery, queued, for every active webhook that listens to the event
     * and whose owner may receive it. Returns how many were queued.
     *
     * @param  array<string, mixed>  $data
     */
    public function dispatch(string $event, array $data, ?Model $onlyFor = null): int
    {
        $canReceive = Account::option('webhooks.can_receive');
        $count = 0;

        Webhook::query()
            ->with('user')
            ->where('is_active', true)
            ->when($onlyFor !== null, fn ($query) => $query
                ->where('user_type', $onlyFor->getMorphClass())
                ->where('user_id', $onlyFor->getKey()))
            ->each(function (Webhook $webhook) use ($event, $data, $canReceive, &$count): void {
                $user = $webhook->user;

                if (! $webhook->listensTo($event) || ! $user instanceof Model) {
                    return;
                }

                if ($canReceive instanceof Closure && ! $canReceive($user, $event)) {
                    return;
                }

                $delivery = WebhookDelivery::query()->create([
                    'webhook_id' => $webhook->getKey(),
                    'event' => $event,
                    'payload' => WebhookSender::envelope($event, $data),
                    'status' => WebhookDelivery::PENDING,
                ]);

                DeliverWebhook::dispatch($delivery->getKey());
                $count++;
            });

        return $count;
    }
}
