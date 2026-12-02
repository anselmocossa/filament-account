<?php

namespace Filament\Account\Webhooks;

use Filament\Account\Account;
use Filament\Account\Models\Webhook;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "The webhook stopped": sent once, when it reaches pause_after failures in a row.
 */
class WebhookPaused extends Notification
{
    use Queueable;

    public function __construct(
        public string $url,
        public int $failures,
        public ?string $link = null,
    ) {}

    public static function for(Webhook $webhook, ?string $link = null): static
    {
        return new static($webhook->url, (int) $webhook->consecutive_failures, $link);
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $parameters = [
            'url' => $this->url,
            'host' => (string) (parse_url($this->url, PHP_URL_HOST) ?: $this->url),
            'count' => $this->failures,
            'brand' => Account::brand(),
        ];

        $message = (new MailMessage)
            ->subject(__('filament-account::webhooks.mail.subject', $parameters))
            ->greeting(__('filament-account::account.alerts.greeting', ['name' => $notifiable->name ?? '']))
            ->line(__('filament-account::webhooks.mail.line', $parameters))
            ->line(__('filament-account::webhooks.mail.line_after'));

        if ($this->link !== null) {
            $message->action(__('filament-account::webhooks.mail.action'), $this->link);
        }

        return $message;
    }
}
