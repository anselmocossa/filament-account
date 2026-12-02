<?php

namespace Filament\Account\Notifications\Channels;

/**
 * Sends the notification's toSms() text to the person's main verified phone
 * through the sender the app gave the plugin.
 */
class SmsChannel extends PhoneChannel
{
    protected function channel(): string
    {
        return 'sms';
    }

    protected function method(): string
    {
        return 'toSms';
    }
}
