<?php

namespace Filament\Account\ApiKeys;

use Closure;
use Filament\Account\Account;
use Filament\Account\Models\ApiKey;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Events\TokenAuthenticated;
use Laravel\Sanctum\Sanctum;
use Throwable;

/**
 * Hooks into Sanctum: IP restriction and the last IP a key was used from.
 * Tokens without a row in account_api_keys (made by the app itself) are
 * never touched.
 */
class SanctumIntegration
{
    protected static ?Closure $callback = null;

    protected static mixed $previous = null;

    public static function boot(): void
    {
        $current = Sanctum::$accessTokenAuthenticationCallback;

        // The callback is a static of Sanctum: keep the app's own one, once.
        if ($current !== static::$callback) {
            static::$previous = $current;
        }

        static::$callback = static function ($accessToken, bool $isValid): bool {
            if (is_callable(static::$previous)) {
                $isValid = (bool) (static::$previous)($accessToken, $isValid);
            }

            if (! $isValid || ! Account::option('api_keys.ip_restriction', true)) {
                return $isValid;
            }

            try {
                $ips = ApiKey::query()->where('token_id', $accessToken->getKey())->value('allowed_ips');
            } catch (Throwable) {
                return $isValid;
            }

            return empty($ips) || ApiKeyManager::matchesIp(request()->ip(), (array) $ips);
        };

        Sanctum::authenticateAccessTokensUsing(static::$callback);

        Event::listen(TokenAuthenticated::class, static function (TokenAuthenticated $event): void {
            $ip = request()->ip();

            if ($ip === null) {
                return;
            }

            try {
                ApiKey::query()
                    ->where('token_id', $event->token->getKey())
                    ->where(fn ($query) => $query->whereNull('last_used_ip')->orWhere('last_used_ip', '!=', $ip))
                    ->update(['last_used_ip' => $ip]);
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
