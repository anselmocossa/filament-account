<?php

namespace Filament\Account\Notifications;

use Filament\Account\Account;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The e-mail with the six-digit code of "Sign in with a code".
 */
class LoginCodeNotification extends Notification
{
    public function __construct(
        public string $code,
        public int $minutes,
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
        return (new MailMessage)
            ->subject(__('filament-account::login.mail.subject', ['app' => Account::brand()]))
            ->greeting(__('filament-account::login.mail.greeting'))
            ->line(__('filament-account::login.mail.intro'))
            ->line('**'.$this->code.'**')
            ->line(__('filament-account::login.mail.expires', ['minutes' => $this->minutes]))
            ->line(__('filament-account::login.mail.ignore'));
    }
}
