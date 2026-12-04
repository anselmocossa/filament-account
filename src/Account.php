<?php

namespace Filament\Account;

use Closure;
use Filament\Account\Models\AccountSettings;
use Filament\Account\Models\Activity;
use Filament\Account\Models\Contact;
use Filament\Account\Models\Device;
use Filament\Account\Models\TrustedDevice;
use Filament\Account\Notifications\NotificationRouter;
use Filament\Account\Webhooks\WebhookDispatcher;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;
use Throwable;

/**
 * The account area's entry point for the rest of the application:
 *
 *     Account::log($user, 'security.password_changed');
 *     Account::dispatchWebhook('sale.paid', ['number' => 'FR 2026/1842']);
 *     Account::channelsFor($user, 'sale.voided', ['database', 'mail']);
 */
class Account
{
    /**
     * Events of pages that save on every change: repeats within ten minutes
     * update the last line instead of adding one.
     *
     * @var array<int, string>
     */
    public const COALESCED_EVENTS = ['preferences.updated', 'notifications.updated'];

    /**
     * @var array<string, AccountSettings>
     */
    protected static array $settings = [];

    /**
     * Options of the plugin object that cannot live in the config (closures,
     * form components, rules): kept here so that `config:cache` still works.
     *
     * @var array<string, mixed>
     */
    protected static array $runtimeOptions = [];

    /**
     * A value of config/account.php, as set by the plugin object or the file.
     */
    public static function option(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, static::$runtimeOptions)) {
            return static::$runtimeOptions[$key];
        }

        return config("account.{$key}", $default);
    }

    /**
     * Sets an option of the plugin object: in the config when it can be cached,
     * otherwise only for this request.
     */
    public static function setOption(string $key, mixed $value): void
    {
        if (! array_key_exists($key, static::$replaced)) {
            static::$replaced[$key] = config("account.{$key}");
        }

        if (static::cacheable($value)) {
            unset(static::$runtimeOptions[$key]);
            config(["account.{$key}" => $value]);

            return;
        }

        static::$runtimeOptions[$key] = $value;
    }

    /**
     * The config values that setOption() replaced, to put them back when the
     * next panel applies its own options.
     *
     * @var array<string, mixed>
     */
    protected static array $replaced = [];

    public static function flushOptions(): void
    {
        static::$runtimeOptions = [];
        static::$replaced = [];
    }

    /**
     * Undoes the options of the last panel, so that a panel booted after
     * another one in the same process does not keep its options.
     */
    public static function resetOptions(): void
    {
        foreach (static::$replaced as $key => $value) {
            config(["account.{$key}" => $value]);
        }

        static::$runtimeOptions = [];
        static::$replaced = [];
    }

    protected static function cacheable(mixed $value): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if (! static::cacheable($item)) {
                    return false;
                }
            }

            return true;
        }

        return $value === null || is_scalar($value);
    }

    public static function pageEnabled(string $page): bool
    {
        $value = static::option("pages.{$page}", false);

        return (bool) ($value instanceof Closure ? app()->call($value) : $value);
    }

    public static function user(): ?Model
    {
        $user = Filament::auth()->user() ?? Auth::user();

        return $user instanceof Model ? $user : null;
    }

    /**
     * The person's row in account_settings, created on first use.
     */
    public static function settings(Model $user): AccountSettings
    {
        $key = $user->getMorphClass().':'.$user->getKey();

        if (isset(static::$settings[$key]) && static::$settings[$key]->exists) {
            return static::$settings[$key];
        }

        return static::$settings[$key] = AccountSettings::query()->firstOrCreate([
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->getKey(),
        ]);
    }

    public static function forgetSettings(): void
    {
        static::$settings = [];
    }

    /**
     * Writes a line of the person's activity log. The event is "{file}.{key}",
     * read back as the translation filament-account::{file}.activity.{key}.
     *
     * @param  array<string, mixed>  $properties
     */
    public static function log(Model $user, string $event, array $properties = [], bool $suspicious = false): Activity
    {
        $ip = Request::ip();

        // Pages that save on every change log one line per visit, not one per click.
        if (in_array($event, static::COALESCED_EVENTS, true) && ! $suspicious) {
            $recent = Activity::query()
                ->where('user_type', $user->getMorphClass())
                ->where('user_id', $user->getKey())
                ->where('event', $event)
                ->where('created_at', '>=', now()->subMinutes(10))
                ->latest('created_at')
                ->first();

            if ($recent !== null && $recent->ip_address === $ip) {
                $recent->forceFill([
                    'properties' => array_merge($recent->properties ?? [], $properties) ?: null,
                    'created_at' => now(),
                ])->save();

                return $recent;
            }
        }

        return Activity::query()->create([
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->getKey(),
            'category' => Str::before($event, '.'),
            'event' => $event,
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => $ip,
            'user_agent' => Str::limit((string) Request::userAgent(), 497),
            'location' => static::locate($ip),
            'device_id' => static::currentDevice($user)?->getKey(),
            'is_suspicious' => $suspicious,
            'created_at' => now(),
        ]);
    }

    /**
     * "Maputo, Mozambique" for an IP, when the application says how.
     */
    public static function locate(?string $ip): ?string
    {
        $locate = static::option('activity.locate_ip');

        if ($ip === null || ! $locate instanceof Closure) {
            return null;
        }

        try {
            $location = $locate($ip);
        } catch (Throwable) {
            return null;
        }

        return filled($location) ? (string) $location : null;
    }

    public static function currentDevice(Model $user): ?Device
    {
        if (! app()->bound('session') || ! session()->isStarted()) {
            return null;
        }

        return Device::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->where('session_id', session()->getId())
            ->first();
    }

    /**
     * The person's main e-mail and verified phone, for codes and alerts.
     */
    public static function primaryPhone(Model $user): ?Contact
    {
        return Contact::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->phones()
            ->verified()
            ->orderByDesc('is_primary')
            ->oldest()
            ->first();
    }

    /**
     * Whether a phone channel has a sender: "sms" or "whatsapp".
     */
    public static function canSend(string $channel): bool
    {
        return static::option("senders.{$channel}") instanceof Closure;
    }

    public static function send(string $channel, string $phone, string $message): bool
    {
        $sender = static::option("senders.{$channel}");

        if (! $sender instanceof Closure) {
            return false;
        }

        $sender($phone, $message);

        return true;
    }

    /**
     * Whether the person typed the password within the confirmation window.
     */
    public static function identityConfirmed(): bool
    {
        $minutes = (int) static::option('security.password_confirmation_minutes', 120);

        if ($minutes <= 0) {
            return true;
        }

        $confirmedAt = (int) session('auth.password_confirmed_at', 0);

        return $confirmedAt > 0 && (time() - $confirmedAt) < ($minutes * 60);
    }

    public static function confirmIdentity(): void
    {
        session(['auth.password_confirmed_at' => time()]);
    }

    /**
     * The channels a notification should use for this person and event:
     * call it from the notification's via().
     *
     * @param  array<int, string>  $default
     * @return array<int, string>
     */
    public static function channelsFor(Model $user, string $event, array $default = ['database', 'mail']): array
    {
        return app(NotificationRouter::class)->channelsFor($user, $event, $default);
    }

    /**
     * Sends an event to every active webhook that listens to it and whose
     * owner may receive it, or only to the given person's webhooks.
     *
     * @param  array<string, mixed>  $data
     */
    public static function dispatchWebhook(string $event, array $data, ?Model $onlyFor = null): int
    {
        return app(WebhookDispatcher::class)->dispatch($event, $data, $onlyFor);
    }

    /**
     * "It was me" / "It was not me" on a line of the activity. "Not me" ends
     * every session and forgets every trusted device of the person.
     */
    public static function reviewActivity(Activity $activity, bool $wasMe): void
    {
        $activity->forceFill(['review' => $wasMe ? 'me' : 'not_me'])->save();

        $user = $activity->user;

        if (! $wasMe && $user instanceof Model) {
            static::endSessions($user);
            TrustedDevice::query()
                ->where('user_type', $user->getMorphClass())
                ->where('user_id', $user->getKey())
                ->delete();
            static::log($user, 'security.reported_not_me', ['activity' => $activity->getKey()], suspicious: true);
        }
    }

    /**
     * Ends the person's sessions, all of them or all but the current one.
     */
    public static function endSessions(Model $user, bool $exceptCurrent = false): int
    {
        $current = app()->bound('session') && session()->isStarted() ? session()->getId() : null;

        $devices = Device::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->whereNull('ended_at')
            ->when($exceptCurrent && $current !== null, fn ($query) => $query->where('session_id', '!=', $current))
            ->get();

        foreach ($devices as $device) {
            static::endDevice($device);
        }

        return $devices->count();
    }

    public static function endDevice(Device $device): void
    {
        $device->forceFill(['ended_at' => now()])->save();

        try {
            if (app()->bound('session') && $device->session_id !== session()->getId()) {
                session()->getHandler()->destroy($device->session_id);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public static function brand(): string
    {
        try {
            $brand = Filament::getCurrentOrDefaultPanel()?->getBrandName();
        } catch (Throwable) {
            $brand = null;
        }

        return filled($brand) && is_string($brand) ? $brand : (string) config('app.name');
    }

    public static function isUser(mixed $user): bool
    {
        return $user instanceof Model && $user instanceof Authenticatable;
    }
}
