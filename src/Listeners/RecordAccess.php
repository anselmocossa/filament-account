<?php

namespace Filament\Account\Listeners;

use Filament\Account\Account;
use Filament\Account\Http\Middleware\TrackDevice;
use Filament\Account\Models\Activity;
use Filament\Account\Models\Device;
use Filament\Account\Notifications\SecurityAlert;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Sign-ins, failed attempts, sign-outs and password resets in the person's
 * activity. Never breaks a login: a failure here is only reported.
 */
class RecordAccess
{
    public function login(Login $event): void
    {
        $this->safely(function () use ($event): void {
            $user = $event->user;

            if (! $user instanceof Model) {
                return;
            }

            Account::log($user, 'access.signed_in', ['remember' => $event->remember]);

            $settings = Account::settings($user);

            if ($settings->deletion_requested_at !== null) {
                $settings->forceFill(['deletion_requested_at' => null])->save();
                Account::log($user, 'profile.deletion_cancelled');
            }
        });
    }

    public function failed(Failed $event): void
    {
        $this->safely(function () use ($event): void {
            $user = $event->user;

            if (! $user instanceof Model) {
                return;
            }

            $activity = Account::log($user, 'access.failed', [], suspicious: true);
            $threshold = (int) Account::option('activity.failed_logins_alert', 3);

            if ($threshold <= 0) {
                return;
            }

            $failures = Activity::query()
                ->where('user_type', $user->getMorphClass())
                ->where('user_id', $user->getKey())
                ->where('event', 'access.failed')
                ->where('created_at', '>=', now()->subHour())
                ->count();

            // Once per run of failures: at the threshold, not after.
            if ($failures === $threshold) {
                SecurityAlert::send($user, SecurityAlert::FAILED_LOGINS, $activity, ['count' => $failures]);
            }
        });
    }

    public function logout(Logout $event): void
    {
        $this->safely(function () use ($event): void {
            $user = $event->user;

            if (! $user instanceof Model) {
                return;
            }

            Account::log($user, 'access.signed_out');

            $id = app()->bound('session') ? session(TrackDevice::SESSION_KEY) : null;

            if ($id !== null) {
                Device::query()->whereKey($id)->whereNull('ended_at')->update(['ended_at' => now()]);
            }
        });
    }

    public function passwordReset(PasswordReset $event): void
    {
        $this->safely(function () use ($event): void {
            $user = $event->user;

            if (! $user instanceof Model) {
                return;
            }

            Account::settings($user)->forceFill(['password_changed_at' => now()])->save();
            Account::log($user, 'security.password_reset');
        });
    }

    protected function safely(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
