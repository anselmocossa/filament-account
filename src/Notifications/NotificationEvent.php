<?php

namespace Filament\Account\Notifications;

use Closure;

/**
 * An alert the person can choose channels for, registered by the app:
 *
 *     NotificationEvent::make('sales.voided')
 *         ->label('A sale is voided')
 *         ->group('Sales')
 *         ->channels(['database', 'mail', 'whatsapp'])
 *         ->default(['database', 'mail']);
 */
class NotificationEvent
{
    public const SECURITY_PREFIX = 'security.';

    protected string|Closure|null $label = null;

    protected string|Closure|null $description = null;

    protected string|Closure|null $group = null;

    /**
     * @var array<int, string>
     */
    protected array $channels = ['database', 'mail'];

    /**
     * @var array<int, string>
     */
    protected array $default = ['database'];

    protected bool $locked = false;

    final public function __construct(protected string $key) {}

    public static function make(string $key): static
    {
        return new static($key);
    }

    public function label(string|Closure|null $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function description(string|Closure|null $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function group(string|Closure|null $group): static
    {
        $this->group = $group;

        return $this;
    }

    /**
     * The channels this alert can use: database, mail, sms, whatsapp.
     *
     * @param  array<int, string>  $channels
     */
    public function channels(array $channels): static
    {
        $this->channels = array_values($channels);

        return $this;
    }

    /**
     * The channels on until the person chooses.
     *
     * @param  array<int, string>  $channels
     */
    public function default(array $channels): static
    {
        $this->default = array_values($channels);

        return $this;
    }

    /**
     * A locked alert always reaches the app and the e-mail (security alerts).
     */
    public function locked(bool $condition = true): static
    {
        $this->locked = $condition;

        return $this;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getLabel(): string
    {
        return (string) value($this->label) ?: $this->key;
    }

    public function getDescription(): ?string
    {
        $description = value($this->description);

        return filled($description) ? (string) $description : null;
    }

    public function getGroup(): string
    {
        $group = value($this->group);

        return filled($group) ? (string) $group : __('filament-account::notifications.events.general');
    }

    /**
     * @return array<int, string>
     */
    public function getChannels(): array
    {
        return $this->channels;
    }

    /**
     * @return array<int, string>
     */
    public function getDefault(): array
    {
        return array_values(array_intersect($this->default, $this->channels));
    }

    public function isLocked(): bool
    {
        return $this->locked || $this->isSecurity();
    }

    public function isSecurity(): bool
    {
        return str_starts_with($this->key, static::SECURITY_PREFIX);
    }

    /**
     * The alerts the account area itself sends: always on, never configured away.
     *
     * @return array<string, static>
     */
    public static function security(): array
    {
        $events = [
            static::make('security.new_device')
                ->label(fn (): string => __('filament-account::notifications.events.security.new_device.label'))
                ->description(fn (): ?string => __('filament-account::notifications.events.security.new_device.description'))
                ->channels(['database', 'mail', 'sms', 'whatsapp'])
                ->default(['database', 'mail']),
            static::make('security.credentials_changed')
                ->label(fn (): string => __('filament-account::notifications.events.security.credentials_changed.label'))
                ->channels(['database', 'mail', 'sms', 'whatsapp'])
                ->default(['database', 'mail']),
        ];

        $keyed = [];

        foreach ($events as $event) {
            $keyed[$event->getKey()] = $event->group(fn (): string => __('filament-account::notifications.events.security_group'))->locked();
        }

        return $keyed;
    }
}
