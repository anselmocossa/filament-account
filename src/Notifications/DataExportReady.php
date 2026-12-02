<?php

namespace Filament\Account\Notifications;

use Filament\Account\Account;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class DataExportReady extends Notification
{
    use Queueable;

    public function __construct(public string $export) {}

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
            ->subject(__('filament-account::profile.export.mail.subject', ['brand' => Account::brand()]))
            ->line(__('filament-account::profile.export.mail.line'))
            ->action(__('filament-account::profile.export.mail.action'), URL::temporarySignedRoute('filament-account.export', now()->addDay(), ['export' => $this->export]))
            ->line(__('filament-account::profile.export.mail.expires'));
    }
}
