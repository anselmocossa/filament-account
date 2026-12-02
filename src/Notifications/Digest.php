<?php

namespace Filament\Account\Notifications;

use Filament\Account\Account;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The e-mail of account:send-digests: what the person has not read yet.
 */
class Digest extends Notification
{
    /**
     * @param  array<int, string>  $titles
     */
    public function __construct(protected array $titles, protected int $total, protected ?string $inboxUrl = null) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__('filament-account::notifications.digest.subject', ['brand' => Account::brand()]))
            ->greeting(__('filament-account::notifications.digest.greeting', ['name' => $notifiable->name ?? '']))
            ->line(__('filament-account::notifications.digest.intro', ['count' => $this->total]));

        foreach ($this->titles as $title) {
            $message->line('- '.$title);
        }

        if ($this->total > count($this->titles)) {
            $message->line(__('filament-account::notifications.digest.more', ['count' => $this->total - count($this->titles)]));
        }

        if (filled($this->inboxUrl)) {
            $message->action(__('filament-account::notifications.digest.open'), $this->inboxUrl);
        }

        return $message->line(__('filament-account::notifications.digest.outro'));
    }
}
