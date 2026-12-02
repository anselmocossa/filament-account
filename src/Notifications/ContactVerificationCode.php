<?php

namespace Filament\Account\Notifications;

use Filament\Account\Account;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

class ContactVerificationCode extends Notification
{
    use Queueable;

    public function __construct(
        #[SensitiveParameter] public string $code,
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
            ->subject(__('filament-account::profile.contacts.mail.subject', ['code' => $this->code, 'brand' => Account::brand()]))
            ->line(__('filament-account::profile.contacts.mail.line', ['brand' => Account::brand()]))
            ->line('**'.$this->code.'**')
            ->line(__('filament-account::profile.contacts.mail.expires', ['minutes' => $this->minutes]));
    }
}
