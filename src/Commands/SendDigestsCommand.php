<?php

namespace Filament\Account\Commands;

use Carbon\CarbonImmutable;
use Filament\Account\Account;
use Filament\Account\Models\AccountSettings;
use Filament\Account\Notifications\Digest;
use Filament\Account\Notifications\NotificationRouter;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Throwable;

/**
 * Run it every hour (or more often): it sends the digest to whoever has it on
 * and whose chosen hour has come, with the unread database notifications
 * since the last one.
 */
class SendDigestsCommand extends Command
{
    protected $signature = 'account:send-digests';

    protected $description = 'Send the daily and weekly notification digests of the account area';

    public function handle(): int
    {
        if (! Account::option('notifications.digest', true) || ! NotificationRouter::hasInbox()) {
            return self::SUCCESS;
        }

        $sent = 0;

        AccountSettings::query()
            ->whereNotNull('notifications')
            ->orderBy('id')
            ->each(function (AccountSettings $row) use (&$sent): void {
                try {
                    $user = $row->user;

                    if ($user instanceof Model && $this->sendTo($user)) {
                        $sent++;
                    }
                } catch (Throwable $exception) {
                    report($exception);
                }
            });

        $this->components->info("Digests sent: {$sent}");

        return self::SUCCESS;
    }

    protected function sendTo(Model $user): bool
    {
        $settings = NotificationRouter::settings($user);
        $digest = $settings['digest'];

        if (! in_array($digest['frequency'], ['daily', 'weekly'], true) || ! $settings['channels']['mail'] || blank($user->getAttribute('email'))) {
            return false;
        }

        $slot = $this->slot($user, $digest);

        if ($slot === null || now()->lt($slot)) {
            return false;
        }

        $last = filled($digest['last_sent_at']) ? Date::parse($digest['last_sent_at']) : null;

        if ($last !== null && $last->gte($slot)) {
            return false;
        }

        $since = $last ?? $slot->subDays($digest['frequency'] === 'weekly' ? 7 : 1);
        $unread = $user->unreadNotifications()->where('created_at', '>', $since)->latest()->get();

        $this->remember($user);

        if ($unread->isEmpty() || ! method_exists($user, 'notify')) {
            return false;
        }

        $titles = $unread->take(10)->map(fn ($notification): string => (string) ($notification->data['title'] ?? $notification->data['body'] ?? ''))
            ->filter()
            ->values()
            ->all();

        $user->notify(new Digest($titles, $unread->count(), $this->inboxUrl()));

        return true;
    }

    /**
     * The moment the digest was due last, in the person's timezone: today at
     * the chosen time, or on the chosen weekday for a weekly one.
     *
     * @param  array<string, mixed>  $digest
     */
    protected function slot(Model $user, array $digest): ?CarbonImmutable
    {
        $now = CarbonImmutable::now(NotificationRouter::timezone($user));

        if ($digest['frequency'] === 'weekly' && $now->dayOfWeekIso !== (int) $digest['day']) {
            return null;
        }

        [$hours, $minutes] = array_pad(explode(':', (string) $digest['time']), 2, 0);

        return $now->setTime((int) $hours, (int) $minutes)->utc();
    }

    protected function remember(Model $user): void
    {
        $settings = Account::settings($user);
        $data = (array) ($settings->notifications ?? []);
        $data['digest'] = [...(array) ($data['digest'] ?? []), 'last_sent_at' => now()->toIso8601String()];

        $settings->forceFill(['notifications' => $data])->save();
    }

    protected function inboxUrl(): ?string
    {
        $url = Account::option('notifications.inbox_url');

        if ($url instanceof \Closure) {
            $url = $url();
        }

        return filled($url) ? (string) $url : null;
    }
}
