<?php

namespace Filament\Account\Notifications\Channels;

/**
 * Sends the notification's toWhatsApp() text to the person's main verified
 * phone through the sender the app gave the plugin.
 */
class WhatsAppChannel extends PhoneChannel
{
    protected function channel(): string
    {
        return 'whatsapp';
    }

    protected function method(): string
    {
        return 'toWhatsApp';
    }
}
