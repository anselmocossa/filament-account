<?php

namespace Filament\Account\Auth;

use Closure;
use Filament\Account\Account;
use Filament\Account\Models\TrustedDevice;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

/**
 * "Do not ask for the code on this device for N days": a random token in a
 * cookie, its hash in account_trusted_devices.
 */
class TrustedDevices
{
    public const COOKIE = 'filament_account_trusted_device';

    public static function days(): int
    {
        return max(0, (int) Account::option('security.trusted_devices_days', 30));
    }

    public static function enabled(): bool
    {
        return static::days() > 0;
    }

    /**
     * On for the panel and not turned off by the person (Security page switch).
     */
    public static function allowedFor(?Model $user): bool
    {
        if ($user === null || ! static::enabled()) {
            return false;
        }

        return (bool) (Account::settings($user)->preferences['trust_devices'] ?? true);
    }

    /**
     * The valid trusted device of this browser for the person, if any.
     */
    public static function current(?Model $user): ?TrustedDevice
    {
        if (! static::allowedFor($user)) {
            return null;
        }

        $token = Request::cookie(static::COOKIE);

        if (! is_string($token) || $token === '') {
            return null;
        }

        $device = TrustedDevice::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->where('token', hash('sha256', $token))
            ->first();

        return $device?->isValid() ? $device : null;
    }

    public static function trust(Model $user): TrustedDevice
    {
        $token = Str::random(60);

        $device = TrustedDevice::query()->create([
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->getKey(),
            'token' => hash('sha256', $token),
            'user_agent' => Str::limit((string) Request::userAgent(), 497),
            'trusted_until' => now()->addDays(static::days()),
            'last_used_at' => now(),
        ]);

        Cookie::queue(Cookie::make(static::COOKIE, $token, static::days() * 24 * 60, secure: Request::isSecure(), httpOnly: true, sameSite: 'lax'));

        Account::log($user, 'security.device_trusted', ['days' => static::days()]);

        return $device;
    }

    public static function forget(TrustedDevice $device): void
    {
        $device->delete();
    }

    /**
     * Runs the login with no second step, for a person on a trusted device.
     * The password is still checked by the login itself.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function withoutChallenge(Panel $panel, Closure $callback): mixed
    {
        $providers = static::providersOf($panel);

        static::setProviders($panel, []);

        try {
            return $callback();
        } finally {
            static::setProviders($panel, $providers);
        }
    }

    public static function providersOf(Panel $panel): mixed
    {
        return Closure::bind(fn () => $this->multiFactorAuthenticationProviders, $panel, Panel::class)();
    }

    public static function setProviders(Panel $panel, mixed $providers): void
    {
        Closure::bind(function () use ($providers): void {
            $this->multiFactorAuthenticationProviders = $providers;
        }, $panel, Panel::class)();
    }
}
