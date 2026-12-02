<?php

namespace Filament\Account\Notifications;

use Filament\Account\Account;
use Filament\Account\Models\Activity;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * "Someone signed in on a new device" and "3 failed attempts": always by
 * e-mail, with a "This was not me" link that ends every session.
 */
class SecurityAlert extends Notification
{
    use Queueable;

    public const NEW_DEVICE = 'new_device';

    public const FAILED_LOGINS = 'failed_logins';

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function __construct(
        public string $type,
        public ?int $activityId = null,
        public array $parameters = [],
    ) {}

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function send(Model $user, string $type, ?Activity $activity = null, array $parameters = []): void
    {
        if (! method_exists($user, 'notify') || blank($user->getAttribute('email'))) {
            return;
        }

        try {
            $user->notify(new static($type, $activity?->getKey(), [
                'device' => $activity?->agent()->label() ?? '',
                'location' => $activity?->location ?? $activity?->ip_address ?? '',
                ...$parameters,
            ]));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $key = "filament-account::account.alerts.{$this->type}";
        $parameters = ['brand' => Account::brand(), ...$this->parameters];

        $message = (new MailMessage)
            ->subject(__("{$key}.subject", $parameters))
            ->greeting(__('filament-account::account.alerts.greeting', ['name' => $notifiable->name ?? '']))
            ->line(__("{$key}.line", $parameters))
            ->line(__('filament-account::account.alerts.if_you', $parameters));

        if ($this->activityId !== null) {
            $message->action(
                __('filament-account::account.alerts.not_me'),
                URL::temporarySignedRoute('filament-account.not-me', now()->addDays(7), ['activity' => $this->activityId]),
            );
        }

        return $message->line(__('filament-account::account.alerts.always_on'));
    }
}
