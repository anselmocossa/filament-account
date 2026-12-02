<?php

namespace Filament\Account\Notifications\Channels;

use Filament\Account\Account;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;

abstract class PhoneChannel
{
    abstract protected function channel(): string;

    abstract protected function method(): string;

    public function send(mixed $notifiable, Notification $notification): void
    {
        $method = $this->method();

        if (! $notifiable instanceof Model || ! method_exists($notification, $method)) {
            return;
        }

        $message = $notification->{$method}($notifiable);
        $message = is_object($message) && method_exists($message, '__toString') ? (string) $message : $message;
        $phone = Account::primaryPhone($notifiable);

        if ($phone === null || ! is_string($message) || $message === '') {
            return;
        }

        Account::send($this->channel(), $phone->value, $message);
    }
}
