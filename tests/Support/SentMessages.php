<?php

namespace Filament\Account\Tests\Support;

/**
 * What the test senders "sent" by SMS and WhatsApp.
 */
class SentMessages
{
    /**
     * @var array<int, array{channel: string, phone: string, message: string}>
     */
    public static array $messages = [];

    public static function push(string $channel, string $phone, string $message): void
    {
        static::$messages[] = compact('channel', 'phone', 'message');
    }

    public static function last(): ?array
    {
        return static::$messages === [] ? null : static::$messages[array_key_last(static::$messages)];
    }

    public static function code(): ?string
    {
        preg_match('/\b(\d{6})\b/', static::last()['message'] ?? '', $matches);

        return $matches[1] ?? null;
    }

    public static function reset(): void
    {
        static::$messages = [];
    }
}
