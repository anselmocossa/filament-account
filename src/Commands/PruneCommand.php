<?php

namespace Filament\Account\Commands;

use Closure;
use Filament\Account\Account;
use Filament\Account\Auth\LoginCodes;
use Filament\Account\Models\AccountSettings;
use Filament\Account\Models\Activity;
use Filament\Account\Models\ApiKey;
use Filament\Account\Models\ConnectedAccount;
use Filament\Account\Models\Contact;
use Filament\Account\Models\Device;
use Filament\Account\Models\TrustedDevice;
use Filament\Account\Models\Webhook;
use Filament\Account\Models\WebhookDelivery;
use Filament\Account\Support\DataExport;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Housekeeping, once a day: old activity, idle and ended sessions, expired
 * trusted devices, old webhook deliveries, codes and exported files, and the
 * accounts whose deletion was asked more than grace_days ago.
 */
class PruneCommand extends Command
{
    protected $signature = 'account:prune';

    protected $description = 'Remove old activity, ended sessions, expired trusted devices and old webhook deliveries';

    public function handle(): int
    {
        $retention = (int) Account::option('activity.retention_days', 90);

        if ($retention > 0) {
            $count = Activity::query()->where('created_at', '<', now()->subDays($retention))->delete();
            $this->components->info("Activity: {$count}");
        }

        $idleDays = (int) Account::option('security.session_idle_days', 30);

        if ($idleDays > 0) {
            Device::query()
                ->whereNull('ended_at')
                ->where('last_active_at', '<', now()->subDays($idleDays))
                ->get()
                ->each(fn (Device $device) => Account::endDevice($device));
        }

        $count = Device::query()->whereNotNull('ended_at')->where('ended_at', '<', now()->subDays(max($retention, 1)))->delete();
        $this->components->info("Devices: {$count}");

        $count = TrustedDevice::query()->where('trusted_until', '<', now())->delete();
        $this->components->info("Trusted devices: {$count}");

        if (Schema::hasTable('account_login_codes')) {
            $this->components->info('Login codes: '.LoginCodes::prune());
        }

        $count = WebhookDelivery::query()->where('created_at', '<', now()->subDays(30))->delete();
        $this->components->info("Webhook deliveries: {$count}");

        Contact::query()
            ->whereNotNull('code')
            ->where('code_expires_at', '<', now())
            ->update(['code' => null]);

        foreach (glob(DataExport::directory().'/*.zip') ?: [] as $file) {
            if (filemtime($file) < now()->subDay()->getTimestamp()) {
                @unlink($file);
            }
        }

        $this->components->info('Deleted accounts: '.$this->deleteAccounts());

        return self::SUCCESS;
    }

    protected function deleteAccounts(): int
    {
        if (! Account::option('profile.delete_account.enabled', false)) {
            return 0;
        }

        $graceDays = max(0, (int) Account::option('profile.delete_account.grace_days', 30));
        $using = Account::option('profile.delete_account.using');
        $deleted = 0;

        AccountSettings::query()
            ->whereNotNull('deletion_requested_at')
            ->where('deletion_requested_at', '<=', now()->subDays($graceDays))
            ->get()
            ->each(function (AccountSettings $settings) use ($using, &$deleted): void {
                $user = $settings->user;

                try {
                    if ($user instanceof Model) {
                        $using instanceof Closure ? $using($user) : $user->delete();
                    }

                    $this->forget((string) $settings->user_type, $settings->user_id);
                    $deleted++;
                } catch (Throwable $exception) {
                    report($exception);
                    $this->components->error("Account {$settings->user_type}#{$settings->user_id}: {$exception->getMessage()}");
                }
            });

        return $deleted;
    }

    /**
     * Removes what this plugin keeps about a deleted person.
     */
    protected function forget(string $type, mixed $id): void
    {
        ApiKey::query()->where('user_type', $type)->where('user_id', $id)->get()->each(function (ApiKey $key): void {
            rescue(fn () => $key->token()->delete(), report: false);
        });

        $models = [Contact::class, Device::class, TrustedDevice::class, Activity::class, ApiKey::class, ConnectedAccount::class, Webhook::class, AccountSettings::class];

        foreach ($models as $model) {
            $model::query()->where('user_type', $type)->where('user_id', $id)->get()->each->delete();
        }
    }
}
