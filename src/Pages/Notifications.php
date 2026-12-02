<?php

namespace Filament\Account\Pages;

use Closure;
use Filament\Account\Account;
use Filament\Account\Notifications\NotificationEvent;
use Filament\Account\Notifications\NotificationRouter;
use Filament\Account\Notifications\TestNotification;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Throwable;

/**
 * Channels, the event by channel matrix, the e-mail digest and "Do not
 * disturb". Every click saves, in account_settings.notifications.
 */
class Notifications extends AccountPage
{
    protected static string $key = 'notifications';

    protected static string $group = 'personal';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament-account::pages.notifications';

    /**
     * @var array<string, bool>
     */
    public array $channels = [];

    /**
     * @var array<string, array<int, string>>
     */
    public array $events = [];

    /**
     * @var array{frequency: string, day: int|string, time: string}
     */
    public array $digest = [];

    /**
     * @var array{enabled: bool, from: string, to: string, weekends: bool}
     */
    public array $quiet = [];

    public function mount(): void
    {
        $settings = NotificationRouter::settings($this->user());

        $this->channels = $settings['channels'];
        $this->events = $settings['events'];
        $this->digest = collect($settings['digest'])->only(['frequency', 'day', 'time'])->all();
        $this->quiet = $settings['quiet'];
    }

    // Channels -----------------------------------------------------------------

    public function toggleChannel(string $channel): void
    {
        if (! in_array($channel, NotificationRouter::offered(), true) || ! NotificationRouter::usable($this->user(), $channel)) {
            return;
        }

        $this->channels[$channel] = ! ($this->channels[$channel] ?? false);

        $this->persist('channels');
    }

    // The matrix -------------------------------------------------------------------

    public function toggleEvent(string $key, string $channel): void
    {
        $event = NotificationRouter::events()[$key] ?? null;

        if ($event === null || ! $this->cellEditable($event, $channel)) {
            return;
        }

        $current = $this->selectedFor($event);

        $this->events[$key] = in_array($channel, $current, true)
            ? array_values(array_diff($current, [$channel]))
            : array_values(array_unique([...$current, $channel]));

        $this->persist('events');
    }

    public function resetEvents(): void
    {
        $this->events = [];

        $this->persist('events');
    }

    /**
     * @return array<int, string>
     */
    public function selectedFor(NotificationEvent $event): array
    {
        $settings = ['events' => $this->events];

        return NotificationRouter::selected($settings, $event);
    }

    /**
     * Whether a cell is ticked: locked alerts always reach the app and e-mail.
     */
    public function cellChecked(NotificationEvent $event, string $channel): bool
    {
        if (! in_array($channel, $event->getChannels(), true)) {
            return false;
        }

        if ($event->isLocked() && in_array($channel, ['database', 'mail'], true)) {
            return true;
        }

        return in_array($channel, $this->selectedFor($event), true);
    }

    /**
     * Whether the person can change a cell: the channel is on and reachable,
     * and the alert allows the channel and does not lock it.
     */
    public function cellEditable(NotificationEvent $event, string $channel): bool
    {
        if (! in_array($channel, $event->getChannels(), true) || ! in_array($channel, $this->visibleChannels(), true)) {
            return false;
        }

        if ($event->isLocked() && in_array($channel, ['database', 'mail'], true)) {
            return false;
        }

        return (bool) ($this->channels[$channel] ?? false) && NotificationRouter::usable($this->user(), $channel);
    }

    /**
     * @return array<int, string>
     */
    public function visibleChannels(): array
    {
        return NotificationRouter::offered();
    }

    /**
     * The alerts by group, in the order the app registered them (security last).
     *
     * @return array<string, array<int, NotificationEvent>>
     */
    public function groupedEvents(): array
    {
        $groups = [];

        foreach (NotificationRouter::events() as $event) {
            $groups[$event->getGroup()][] = $event;
        }

        return $groups;
    }

    // Digest and quiet hours ---------------------------------------------------------

    public function updatedDigest(): void
    {
        $this->digest = [
            'frequency' => in_array($this->digest['frequency'] ?? null, ['daily', 'weekly', 'never'], true) ? $this->digest['frequency'] : 'never',
            'day' => min(7, max(1, (int) ($this->digest['day'] ?? 1))),
            'time' => $this->cleanTime($this->digest['time'] ?? null, '08:00'),
        ];

        $this->persist('digest');
    }

    public function setFrequency(string $frequency): void
    {
        $this->digest['frequency'] = $frequency;

        $this->updatedDigest();
    }

    public function updatedQuiet(): void
    {
        $this->quiet = [
            'enabled' => (bool) ($this->quiet['enabled'] ?? false),
            'from' => $this->cleanTime($this->quiet['from'] ?? null, '20:00'),
            'to' => $this->cleanTime($this->quiet['to'] ?? null, '07:00'),
            'weekends' => (bool) ($this->quiet['weekends'] ?? false),
        ];

        $this->persist('quiet');
    }

    public function toggleQuiet(): void
    {
        $this->quiet['enabled'] = ! ($this->quiet['enabled'] ?? false);

        $this->updatedQuiet();
    }

    protected function cleanTime(mixed $time, string $fallback): string
    {
        return is_string($time) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) === 1 ? $time : $fallback;
    }

    // Test alert ---------------------------------------------------------------------

    public function sendTest(): void
    {
        $user = $this->user();
        $sent = [];

        foreach (NotificationRouter::offered() as $channel) {
            if (! ($this->channels[$channel] ?? false) || ! NotificationRouter::usable($user, $channel)) {
                continue;
            }

            if ($channel === 'database') {
                Notification::make()
                    ->title(__('filament-account::notifications.test.title'))
                    ->body(__('filament-account::notifications.test.body'))
                    ->icon(Heroicon::OutlinedBell)
                    ->sendToDatabase($user);
            } elseif (method_exists($user, 'notify')) {
                $user->notify(new TestNotification([NotificationRouter::CLASSES[$channel] ?? $channel]));
            }

            $sent[] = __('filament-account::notifications.channels.'.$channel);
        }

        if ($sent === []) {
            Notification::make()
                ->title(__('filament-account::notifications.test.none'))
                ->body(__('filament-account::notifications.test.none_body'))
                ->warning()
                ->send();

            return;
        }

        Account::log($user, 'notifications.test_sent', ['channels' => $sent]);

        Notification::make()
            ->title(__('filament-account::notifications.test.sent'))
            ->body(__('filament-account::notifications.test.sent_to', ['channels' => implode(', ', $sent)]))
            ->success()
            ->send();
    }

    // The side card --------------------------------------------------------------------

    /**
     * @return array{unread: int, week: int, silenced: int}
     */
    public function inboxStats(): array
    {
        $user = $this->user();
        $unread = 0;
        $week = 0;

        if (NotificationRouter::hasInbox() && method_exists($user, 'notifications')) {
            try {
                $unread = $user->unreadNotifications()->count();
                $week = $user->notifications()->where('created_at', '>=', now()->startOfWeek())->count();
            } catch (Throwable) {
                // The app's notifications table is not the standard one.
            }
        }

        return ['unread' => $unread, 'week' => $week, 'silenced' => NotificationRouter::silenced($user)];
    }

    public function inboxUrl(): ?string
    {
        $url = Account::option('notifications.inbox_url');

        if ($url instanceof Closure) {
            $url = $url();
        }

        if (filled($url)) {
            return (string) $url;
        }

        $history = '\\Filament\\NotificationsHistory\\Pages\\NotificationsHistory';

        if (class_exists($history)) {
            try {
                return $history::getUrl();
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }

    public function channelHint(string $channel): ?string
    {
        $user = $this->user();

        return match ($channel) {
            'mail' => filled($user->getAttribute('email')) ? (string) $user->getAttribute('email') : __('filament-account::notifications.channels.no_email'),
            'sms', 'whatsapp' => ($phone = Account::primaryPhone($user)) !== null
                ? $phone->formatted().($channel === 'sms' ? ' · '.__('filament-account::notifications.channels.sms_cost') : '')
                : __('filament-account::notifications.channels.no_phone'),
            default => __('filament-account::notifications.channels.database_hint'),
        };
    }

    public function digestEnabled(): bool
    {
        return (bool) Account::option('notifications.digest', true);
    }

    public function quietEnabled(): bool
    {
        return (bool) Account::option('notifications.quiet_hours', true);
    }

    // Saving -------------------------------------------------------------------------

    protected function persist(string $what): void
    {
        $user = $this->user();
        $settings = Account::settings($user);
        $data = (array) ($settings->notifications ?? []);

        $data['channels'] = $this->channels;
        $data['events'] = $this->events;
        $data['digest'] = [...(array) ($data['digest'] ?? []), ...$this->digest];
        $data['quiet'] = $this->quiet;

        $settings->forceFill(['notifications' => $data])->save();

        Account::log($user, 'notifications.updated', ['section' => $what]);

        Notification::make()->title(__('filament-account::notifications.saved'))->success()->duration(2000)->send();
    }
}
