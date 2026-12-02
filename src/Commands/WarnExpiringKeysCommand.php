<?php

namespace Filament\Account\Commands;

use Filament\Account\Account;
use Filament\Account\ApiKeys\ApiKeyManager;
use Filament\Account\ApiKeys\KeyExpiring;
use Filament\Account\Models\ApiKey;
use Filament\Account\Pages\ApiKeys;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\Sanctum;
use Throwable;

class WarnExpiringKeysCommand extends Command
{
    protected $signature = 'account:warn-expiring-keys';

    protected $description = 'Warn people whose API keys expire soon and revoke the unused ones';

    public function handle(): int
    {
        if (! class_exists(Sanctum::class)) {
            return self::SUCCESS;
        }

        $revoked = $this->revokeUnused();
        $warned = $this->warnExpiring();

        $this->components->info("Revoked: {$revoked}. Warned: {$warned}.");

        return self::SUCCESS;
    }

    /**
     * Keys not used for unused_revoke_days (or never used and older than that).
     */
    protected function revokeUnused(): int
    {
        $days = (int) Account::option('api_keys.unused_revoke_days', 90);

        if ($days <= 0) {
            return 0;
        }

        $limit = now()->subDays($days);
        $count = 0;

        ApiKey::query()
            ->with(['token', 'user'])
            ->whereHas('token', fn ($query) => $query->where(fn ($query) => $query
                ->where('last_used_at', '<', $limit)
                ->orWhere(fn ($query) => $query->whereNull('last_used_at')->where('created_at', '<', $limit))))
            ->get()
            ->each(function (ApiKey $key) use (&$count): void {
                $name = (string) $key->token?->name;
                $user = $key->user;

                ApiKeyManager::revoke($key);
                $count++;

                if ($user instanceof Model) {
                    Account::log($user, 'api_keys.revoked_unused', ['name' => $name]);
                }
            });

        return $count;
    }

    /**
     * Keys that expire within warning_days, once each.
     */
    protected function warnExpiring(): int
    {
        $days = (int) Account::option('api_keys.warning_days', 14);

        if ($days <= 0) {
            return 0;
        }

        $count = 0;

        ApiKey::query()
            ->with(['token', 'user'])
            ->whereNull('expiry_warned_at')
            ->whereHas('token', fn ($query) => $query
                ->where('expires_at', '>', now())
                ->where('expires_at', '<=', now()->addDays($days)))
            ->get()
            ->each(function (ApiKey $key) use (&$count): void {
                $user = $key->user;

                if (! $user instanceof Model || ! method_exists($user, 'notify') || blank($user->getAttribute('email'))) {
                    return;
                }

                try {
                    $url = ApiKeys::getUrl();
                } catch (Throwable) {
                    $url = null;
                }

                try {
                    $user->notify(new KeyExpiring((string) $key->token->name, $key->token->expires_at, $url));
                } catch (Throwable $exception) {
                    report($exception);

                    return;
                }

                $key->forceFill(['expiry_warned_at' => now()])->save();
                $count++;
            });

        return $count;
    }
}
