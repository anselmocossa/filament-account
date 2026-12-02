<?php

namespace Filament\Account\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The "Send a test alert" button: the same words on every channel.
 */
class TestNotification extends Notification
{
    /**
     * @param  array<int, string>  $channels
     */
    public function __construct(protected array $channels) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('filament-account::notifications.test.title'))
            ->line(__('filament-account::notifications.test.body'));
    }

    public function toSms(object $notifiable): string
    {
        return __('filament-account::notifications.test.title').': '.__('filament-account::notifications.test.body');
    }

    public function toWhatsApp(object $notifiable): string
    {
        return $this->toSms($notifiable);
    }
}
