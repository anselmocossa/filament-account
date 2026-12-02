<?php

namespace Filament\Account\ApiKeys;

use Filament\Account\Account;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * "The key X expires on ...": one e-mail per key, sent by account:warn-expiring-keys.
 */
class KeyExpiring extends Notification
{
    use Queueable;

    public function __construct(
        public string $name,
        public Carbon $expiresAt,
        public ?string $url = null,
    ) {}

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
            'name' => $this->name,
            'brand' => Account::brand(),
            'date' => $this->expiresAt->format('d/m/Y'),
        ];

        $message = (new MailMessage)
            ->subject(__('filament-account::api_keys.mail.subject', $parameters))
            ->greeting(__('filament-account::account.alerts.greeting', ['name' => $notifiable->name ?? '']))
            ->line(__('filament-account::api_keys.mail.line', $parameters))
            ->line(__('filament-account::api_keys.mail.line_after'));

        if ($this->url !== null) {
            $message->action(__('filament-account::api_keys.mail.action'), $this->url);
        }

        return $message;
    }
}
