<?php

namespace Filament\Account\Auth;

use Filament\Account\Account;
use Filament\Account\Models\LoginCode;
use Filament\Account\Notifications\LoginCodeNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

/**
 * Sends and checks the codes of "Sign in with a code". It never creates an
 * account: the login page sends a code only to an account that may sign in.
 *
 *     LoginCodes::send('celia@ted.co.mz', request()->ip(), request()->userAgent());
 *     LoginCodes::confirm('celia@ted.co.mz', '123456'); // throws when it is not right
 */
class LoginCodes
{
    public static function enabled(): bool
    {
        return (bool) Account::option('login.code.enabled', false);
    }

    public static function minutes(): int
    {
        return max(1, (int) Account::option('login.code.minutes', 10));
    }

    public static function resendSeconds(): int
    {
        return max(0, (int) Account::option('login.code.resend_seconds', 60));
    }

    public static function attempts(): int
    {
        return max(1, (int) Account::option('login.code.attempts', 5));
    }

    /**
     * Sends a new code to the e-mail; the codes not used before stop working.
     *
     * @throws RuntimeException when the last code went out too recently
     */
    public static function send(string $email, ?string $ip = null, ?string $userAgent = null): string
    {
        $email = static::normalise($email);
        $wait = static::secondsToWait($email);

        if ($wait > 0) {
            throw new RuntimeException(__('filament-account::login.code.wait', ['seconds' => $wait]));
        }

        $code = (string) random_int(100000, 999999);

        // The e-mail goes inside the transaction: when it fails, no code is
        // kept, so the person is not made to wait for a code that never came.
        DB::transaction(function () use ($email, $code, $ip, $userAgent): void {
            LoginCode::query()
                ->where('email', $email)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            LoginCode::query()->create([
                'email' => $email,
                'code_hash' => hash('sha256', $code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(static::minutes()),
                'ip' => $ip,
                'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
            ]);

            Notification::route('mail', $email)->notify(new LoginCodeNotification($code, static::minutes()));
        });

        return $code;
    }

    /**
     * Uses up the code when it is right.
     *
     * @throws RuntimeException with the reason, ready to show
     */
    public static function confirm(string $email, string $code): void
    {
        $email = static::normalise($email);
        $code = preg_replace('/\D/', '', $code) ?? '';

        $loginCode = LoginCode::query()
            ->where('email', $email)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($loginCode === null) {
            throw new RuntimeException(__('filament-account::login.code.none'));
        }

        if ($loginCode->isExpired()) {
            throw new RuntimeException(__('filament-account::login.code.expired'));
        }

        if ($loginCode->attempts >= static::attempts()) {
            throw new RuntimeException(__('filament-account::login.code.no_attempts_left'));
        }

        if (strlen($code) !== 6 || ! $loginCode->matches($code)) {
            $loginCode->increment('attempts');

            throw new RuntimeException(__('filament-account::login.code.wrong'));
        }

        $loginCode->forceFill(['consumed_at' => now()])->save();
    }

    public static function secondsToWait(string $email): int
    {
        $last = LoginCode::query()->where('email', static::normalise($email))->latest('id')->first();

        if ($last === null) {
            return 0;
        }

        $elapsed = (int) $last->created_at->diffInSeconds(now(), absolute: true);

        return max(0, static::resendSeconds() - $elapsed);
    }

    /**
     * Removes the codes past their time, used or not.
     */
    public static function prune(): int
    {
        return LoginCode::query()->where('expires_at', '<', now()->subDay())->delete();
    }

    protected static function normalise(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
