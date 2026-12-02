<?php

namespace Filament\Account\Notifications;

use Carbon\CarbonInterface;
use Closure;
use Filament\Account\Account;
use Filament\Account\Notifications\Channels\SmsChannel;
use Filament\Account\Notifications\Channels\WhatsAppChannel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Which channels a notification uses for a person and an event, from the
 * Notifications page: the matrix, the channels that are off and "Do not
 * disturb". Call it from a notification's via() as Account::channelsFor().
 */
class NotificationRouter
{
    public const CHANNELS = ['database', 'mail', 'sms', 'whatsapp'];

    /**
     * @var array<string, class-string>
     */
    public const CLASSES = [
        'sms' => SmsChannel::class,
        'whatsapp' => WhatsAppChannel::class,
    ];

    /**
     * @param  array<int, string>  $default
     * @return array<int, string>
     */
    public function channelsFor(Model $user, string $event, array $default = ['database', 'mail']): array
    {
        $settings = static::settings($user);
        $definition = static::events()[$event] ?? null;
        $locked = $definition?->isLocked() ?? str_starts_with($event, NotificationEvent::SECURITY_PREFIX);

        $wanted = $definition !== null
            ? static::selected($settings, $definition)
            : array_values($default);

        if ($locked) {
            $wanted = array_merge(['database', 'mail'], $wanted);
        }

        $channels = [];

        foreach (array_unique($wanted) as $channel) {
            if (! in_array($channel, static::CHANNELS, true) || ! static::reaches($user, $channel, $settings, $locked)) {
                continue;
            }

            $channels[] = $channel;
        }

        if (! $locked && static::isQuiet($user, $settings)) {
            $silenced = array_diff($channels, ['database']);
            $channels = ['database'];

            if ($silenced !== []) {
                static::countSilenced($user);
            }
        }

        return array_map(fn (string $channel): string => static::CLASSES[$channel] ?? $channel, array_values($channels));
    }

    /**
     * The person's notification settings with every default filled in.
     *
     * @return array{channels: array<string, bool>, events: array<string, array<int, string>>, digest: array<string, mixed>, quiet: array<string, mixed>}
     */
    public static function settings(Model $user): array
    {
        try {
            $stored = (array) (Account::settings($user)->notifications ?? []);
        } catch (Throwable) {
            $stored = [];
        }

        $channels = ['database' => true, 'mail' => true, 'sms' => false, 'whatsapp' => false];

        foreach ((array) ($stored['channels'] ?? []) as $channel => $on) {
            if (array_key_exists($channel, $channels)) {
                $channels[$channel] = (bool) $on;
            }
        }

        return [
            'channels' => $channels,
            'events' => array_map(fn (mixed $list): array => array_values((array) $list), (array) ($stored['events'] ?? [])),
            'digest' => array_replace(['frequency' => 'never', 'day' => 1, 'time' => '08:00', 'last_sent_at' => null], (array) ($stored['digest'] ?? [])),
            'quiet' => array_replace(['enabled' => false, 'from' => '20:00', 'to' => '07:00', 'weekends' => false], (array) ($stored['quiet'] ?? [])),
        ];
    }

    /**
     * Every alert the person can see: the app's own, then security.
     *
     * @return array<string, NotificationEvent>
     */
    public static function events(): array
    {
        $configured = Account::option('notifications.events', []);

        if ($configured instanceof Closure) {
            $configured = app()->call($configured);
        }

        $events = [];

        foreach ((array) $configured as $event) {
            if ($event instanceof NotificationEvent) {
                $events[$event->getKey()] = $event;
            }
        }

        return array_merge($events, NotificationEvent::security());
    }

    /**
     * The channels the account area offers at all, in a fixed order.
     *
     * @return array<int, string>
     */
    public static function offered(): array
    {
        $configured = (array) Account::option('notifications.channels', static::CHANNELS);

        return array_values(array_filter(
            static::CHANNELS,
            fn (string $channel): bool => in_array($channel, $configured, true)
                && (! in_array($channel, ['sms', 'whatsapp'], true) || Account::canSend($channel)),
        ));
    }

    /**
     * Whether the person can be reached on a channel right now: it has the
     * address or phone it needs.
     */
    public static function usable(Model $user, string $channel): bool
    {
        return match ($channel) {
            'database' => true,
            'mail' => filled($user->getAttribute('email')),
            'sms', 'whatsapp' => Account::canSend($channel) && Account::primaryPhone($user) !== null,
            default => false,
        };
    }

    /**
     * The channels chosen for an alert: the person's pick, else its default.
     *
     * @param  array<string, mixed>  $settings
     * @return array<int, string>
     */
    public static function selected(array $settings, NotificationEvent $event): array
    {
        $chosen = array_key_exists($event->getKey(), $settings['events'])
            ? array_values((array) $settings['events'][$event->getKey()])
            : $event->getDefault();

        return array_values(array_intersect($chosen, $event->getChannels()));
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected static function reaches(Model $user, string $channel, array $settings, bool $locked): bool
    {
        if ($channel !== 'database' && $channel !== 'mail' && ! in_array($channel, static::offered(), true)) {
            return false;
        }

        $on = (bool) ($settings['channels'][$channel] ?? false);

        if (! $on && ! ($locked && in_array($channel, ['database', 'mail'], true))) {
            return false;
        }

        return static::usable($user, $channel);
    }

    /**
     * Whether "Do not disturb" is holding the person's alerts back now.
     *
     * @param  array<string, mixed>|null  $settings
     */
    public static function isQuiet(Model $user, ?array $settings = null, ?CarbonInterface $at = null): bool
    {
        $quiet = ($settings ?? static::settings($user))['quiet'];

        if (! ($quiet['enabled'] ?? false)) {
            return false;
        }

        $now = ($at ?? now())->copy()->setTimezone(static::timezone($user));

        if (($quiet['weekends'] ?? false) && $now->isWeekend()) {
            return true;
        }

        $from = static::minutes((string) $quiet['from']);
        $to = static::minutes((string) $quiet['to']);
        $current = $now->hour * 60 + $now->minute;

        if ($from === $to) {
            return false;
        }

        return $from < $to ? ($current >= $from && $current < $to) : ($current >= $from || $current < $to);
    }

    public static function timezone(Model $user): string
    {
        try {
            $timezone = Account::settings($user)->preferences['timezone'] ?? null;
        } catch (Throwable) {
            $timezone = null;
        }

        return is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true)
            ? $timezone
            : (string) config('app.timezone', 'UTC');
    }

    public static function minutes(string $time): int
    {
        [$hours, $minutes] = array_pad(explode(':', $time), 2, 0);

        return ((int) $hours) * 60 + (int) $minutes;
    }

    public static function silencedKey(Model $user): string
    {
        return 'account:silenced:'.$user->getMorphClass().':'.$user->getKey().':'.now()->format('o-W');
    }

    public static function silenced(Model $user): int
    {
        return (int) Cache::get(static::silencedKey($user), 0);
    }

    protected static function countSilenced(Model $user): void
    {
        $key = static::silencedKey($user);

        Cache::add($key, 0, now()->addDays(9));
        Cache::increment($key);
    }

    /**
     * Whether the notifications table exists (it is the app's to create).
     */
    public static function hasInbox(): bool
    {
        try {
            return Schema::hasTable('notifications');
        } catch (Throwable) {
            return false;
        }
    }
}
