<?php

namespace Filament\Account\Pages;

use Closure;
use Filament\Account\Account;
use Filament\Account\Models\Webhook;
use Filament\Account\Models\WebhookDelivery;
use Filament\Account\Webhooks\DeliverWebhook;
use Filament\Account\Webhooks\WebhookSender;
use Filament\Account\Webhooks\WebhookUrl;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The addresses that receive a signed POST for each event: list, add and
 * edit, the secret, deliveries with resend, pause and resume.
 */
class Webhooks extends AccountPage
{
    protected static string $key = 'webhooks';

    protected static string $group = 'developers';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament-account::pages.webhooks';

    /**
     * The tab of the deliveries panel: all or failed.
     */
    public string $deliveryFilter = 'all';

    /**
     * The uuid of the delivery opened in the panel.
     */
    public ?string $openDelivery = null;

    public static function getNavigationBadge(): ?string
    {
        $user = Account::user();

        if ($user === null) {
            return null;
        }

        try {
            $count = Webhook::query()->where('user_type', $user->getMorphClass())->where('user_id', $user->getKey())->count();
        } catch (Throwable) {
            return null;
        }

        return $count > 0 ? (string) $count : null;
    }

    protected function identityActions(): array
    {
        return ['deleteWebhook', 'revealSecret', 'regenerateSecret'];
    }

    // Data ------------------------------------------------------------------

    /**
     * @return Builder<Webhook>
     */
    protected function mine(): Builder
    {
        $user = $this->user();

        return Webhook::query()->where('user_type', $user->getMorphClass())->where('user_id', $user->getKey());
    }

    protected function findWebhook(mixed $id): Webhook
    {
        return $this->mine()->findOrFail($id);
    }

    public static function limit(): int
    {
        return max(1, (int) Account::option('webhooks.limit', 10));
    }

    public function atLimit(): bool
    {
        return $this->mine()->count() >= static::limit();
    }

    /**
     * The events this person may receive, by group: ['Sales' => ['sale.paid' => 'A sale is paid']].
     *
     * @return array<string, array<string, string>>
     */
    public function availableEvents(): array
    {
        $user = $this->user();
        $canReceive = Account::option('webhooks.can_receive');
        $groups = [];

        foreach ((array) Account::option('webhooks.events', []) as $group => $events) {
            $events = array_filter(
                (array) $events,
                fn (mixed $label, string|int $event): bool => ! $canReceive instanceof Closure || (bool) $canReceive($user, (string) $event),
                ARRAY_FILTER_USE_BOTH,
            );

            if ($events !== []) {
                $groups[(string) $group] = array_map('strval', $events);
            }
        }

        return $groups;
    }

    /**
     * What the list shows for each webhook.
     *
     * @return array<int, array<string, mixed>>
     */
    public function rows(): array
    {
        $pauseAfter = (int) Account::option('webhooks.pause_after', 15);

        return $this->mine()->latest()->get()->map(function (Webhook $webhook) use ($pauseAfter): array {
            $events = $webhook->events;
            $shown = $events === null ? [] : array_slice($events, 0, 4);

            $summary = $events === null
                ? __('filament-account::webhooks.all_events')
                : implode(', ', $shown).(count($events) > 4 ? ' '.__('filament-account::webhooks.and_more', ['count' => count($events) - 4]) : '');

            $paused = ! $webhook->is_active;

            return [
                'id' => $webhook->getKey(),
                'url' => $webhook->url,
                'description' => $webhook->description,
                'active' => ! $paused,
                'summary' => $summary,
                'note' => $paused
                    ? ($webhook->paused_reason === 'failures'
                        ? __('filament-account::webhooks.paused_failures', ['count' => max($webhook->consecutive_failures, $pauseAfter)])
                        : __('filament-account::webhooks.paused_manual'))
                    : ($webhook->last_delivery_at === null
                        ? __('filament-account::webhooks.no_delivery')
                        : __('filament-account::webhooks.last_delivery', ['time' => $webhook->last_delivery_at->diffForHumans()])),
                'status' => $webhook->last_status,
                'has_delivery' => $webhook->last_delivery_at !== null,
            ];
        })->all();
    }

    /**
     * The last 24 hours, for the right-hand column.
     *
     * @return array{total: int, success: ?float, failed: int, average: ?int}
     */
    public function stats(): array
    {
        $ids = $this->mine()->pluck('id');

        $deliveries = WebhookDelivery::query()
            ->whereIn('webhook_id', $ids)
            ->where('is_test', false)
            ->where('created_at', '>=', now()->subDay());

        $total = (clone $deliveries)->count();
        $delivered = (clone $deliveries)->where('status', WebhookDelivery::DELIVERED)->count();
        $failed = (clone $deliveries)->where('status', WebhookDelivery::FAILED)->count();
        $average = (clone $deliveries)->whereNotNull('duration_ms')->avg('duration_ms');
        $finished = $delivered + $failed;

        return [
            'total' => $total,
            'success' => $finished > 0 ? round($delivered / $finished * 100, 1) : null,
            'failed' => $failed,
            'average' => $average === null ? null : (int) round((float) $average),
        ];
    }

    public function decimal(float $value, int $decimals = 1): string
    {
        return number_format($value, $decimals, str_starts_with(app()->getLocale(), 'pt') ? ',' : '.', ' ');
    }

    public function duration(?int $ms): string
    {
        if ($ms === null) {
            return '';
        }

        return $ms >= 1000
            ? __('filament-account::webhooks.deliveries.seconds', ['value' => $this->decimal($ms / 1000)])
            : $ms.' ms';
    }

    public function statusText(?int $status): string
    {
        return $status === null ? __('filament-account::webhooks.no_response') : $status.' '.(Response::$statusTexts[$status] ?? '');
    }

    // Deliveries panel --------------------------------------------------------

    /**
     * @return Builder<WebhookDelivery>
     */
    protected function deliveriesOf(Webhook $webhook): Builder
    {
        return $webhook->deliveries()->getQuery();
    }

    /**
     * @return array{items: Collection<int, WebhookDelivery>, all: int, failed: int}
     */
    public function deliveriesData(mixed $id): array
    {
        $webhook = $this->findWebhook($id);

        $items = $this->deliveriesOf($webhook)
            ->when($this->deliveryFilter === 'failed', fn ($query) => $query->where('status', WebhookDelivery::FAILED))
            ->latest('id')
            ->limit(50)
            ->get();

        return [
            'webhook' => $webhook,
            'items' => $items,
            'all' => $this->deliveriesOf($webhook)->count(),
            'failed' => $this->deliveriesOf($webhook)->where('status', WebhookDelivery::FAILED)->count(),
        ];
    }

    /**
     * The request as the receiver saw it: line, headers and body.
     */
    public function requestText(Webhook $webhook, WebhookDelivery $delivery): string
    {
        $body = WebhookSender::body($delivery->payload);
        $timestamp = ($delivery->updated_at ?? now())->getTimestamp();
        $lines = ['POST '.WebhookUrl::path($webhook->url)];

        foreach (WebhookSender::headers($webhook->secret, $delivery->event, $delivery->uuid, $body, $timestamp) as $name => $value) {
            $lines[] = $name.': '.$value;
        }

        return implode("\n", $lines)."\n\n".json_encode($delivery->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function responseText(WebhookDelivery $delivery): string
    {
        return $this->statusText($delivery->response_status)
            .($delivery->duration_ms !== null ? ' · '.$this->duration($delivery->duration_ms) : '')
            .(filled($delivery->response_body) ? "\n".$delivery->response_body : '');
    }

    public function showDeliveries(): void
    {
        $this->deliveryFilter = 'all';
        $this->openDelivery = null;
    }

    public function setDeliveryFilter(string $filter): void
    {
        $this->deliveryFilter = $filter === 'failed' ? 'failed' : 'all';
        $this->openDelivery = null;
    }

    public function toggleDelivery(string $uuid): void
    {
        $this->openDelivery = $this->openDelivery === $uuid ? null : $uuid;
    }

    public function resendDelivery(string $uuid): void
    {
        $delivery = WebhookDelivery::query()
            ->whereIn('webhook_id', $this->mine()->select('id'))
            ->where('uuid', $uuid)
            ->firstOrFail();

        $delivery->forceFill([
            'status' => WebhookDelivery::PENDING,
            'attempts' => 0,
            'next_attempt_at' => null,
            'delivered_at' => null,
        ])->save();

        DeliverWebhook::dispatchSync($delivery->getKey(), true);

        Notification::make()->success()->title(__('filament-account::webhooks.deliveries.resent'))->send();
    }

    // Quick actions ----------------------------------------------------------

    public function resumeWebhook(int $id): void
    {
        $webhook = $this->findWebhook($id);

        $webhook->forceFill(['is_active' => true, 'paused_reason' => null, 'consecutive_failures' => 0])->save();
        Account::log($this->user(), 'webhooks.resumed', ['host' => $webhook->host()]);

        Notification::make()->success()->title(__('filament-account::webhooks.resumed'))->send();
    }

    public function pauseWebhook(int $id): void
    {
        $webhook = $this->findWebhook($id);

        $webhook->forceFill(['is_active' => false, 'paused_reason' => 'manual'])->save();
        Account::log($this->user(), 'webhooks.paused', ['host' => $webhook->host()]);

        Notification::make()->success()->title(__('filament-account::webhooks.paused'))->send();
    }

    /**
     * Sends a test event now and says how it went.
     */
    public function testWebhook(int $id): void
    {
        $webhook = $this->findWebhook($id);

        $delivery = $webhook->deliveries()->create([
            'event' => 'webhook.test',
            'payload' => WebhookSender::envelope('webhook.test', ['message' => 'Test event from '.Account::brand()]),
            'status' => WebhookDelivery::PENDING,
            'is_test' => true,
        ]);

        DeliverWebhook::dispatchSync($delivery->getKey(), true);
        Account::log($this->user(), 'webhooks.tested', ['host' => $webhook->host()]);

        $delivery->refresh();
        $this->notifyTest($delivery->response_status, $delivery->status === WebhookDelivery::DELIVERED);
    }

    protected function notifyTest(?int $status, bool $ok): void
    {
        $text = $status === null ? __('filament-account::webhooks.test.no_response') : (string) $status;

        Notification::make()
            ->title(__('filament-account::webhooks.test.'.($ok ? 'ok' : 'failed'), ['status' => $text]))
            ->{$ok ? 'success' : 'danger'}()
            ->send();
    }

    // Add and edit ---------------------------------------------------------------

    /**
     * @return array<int, mixed>
     */
    protected function webhookSchema(bool $editing): array
    {
        $groups = array_values($this->availableEvents());
        $labels = array_keys($this->availableEvents());

        $lists = [];

        foreach ($groups as $index => $events) {
            $lists[] = CheckboxList::make("events_{$index}")
                ->label($labels[$index])
                ->options(array_combine(array_keys($events), array_keys($events)))
                ->extraInputAttributes(['class' => 'fi-account-mono'])
                ->bulkToggleable(false)
                ->columns(1);
        }

        return [
            TextInput::make('url')
                ->label(__('filament-account::webhooks.form.url'))
                ->placeholder('https://')
                ->helperText(__('filament-account::webhooks.form.'.(WebhookUrl::allowsLocal() ? 'url_help_local' : 'url_help')))
                ->required()
                ->maxLength(2000)
                ->extraInputAttributes(['class' => 'fi-account-mono'])
                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if (! WebhookUrl::valid((string) $value)) {
                        $fail(__('filament-account::webhooks.form.url_invalid'));
                    }
                }),
            TextInput::make('description')
                ->label(__('filament-account::webhooks.form.description_label'))
                ->placeholder(__('filament-account::webhooks.form.description_placeholder'))
                ->maxLength(255),
            ToggleButtons::make('scope')
                ->label(__('filament-account::webhooks.form.events'))
                ->options([
                    'all' => __('filament-account::webhooks.form.events_all'),
                    'pick' => __('filament-account::webhooks.form.events_pick'),
                ])
                ->default('all')
                ->inline()
                ->grouped()
                ->live()
                ->visible($groups !== []),
            Grid::make(['default' => 1, 'sm' => 2])
                ->schema($lists)
                ->visible(fn (Get $get): bool => $get('scope') === 'pick'),
            ...($editing ? [] : [
                TextInput::make('secret')
                    ->label(__('filament-account::webhooks.form.secret'))
                    ->password()
                    ->revealable()
                    ->readOnly()
                    ->dehydrated()
                    ->extraInputAttributes(['class' => 'fi-account-mono'])
                    ->suffixAction(
                        Action::make('regenerateFormSecret')
                            ->label(__('filament-account::webhooks.form.regenerate'))
                            ->icon(Heroicon::OutlinedArrowPath)
                            ->action(fn (Set $set) => $set('secret', WebhookSender::newSecret())),
                    ),
            ]),
            Toggle::make('active')
                ->label(__('filament-account::webhooks.form.active')),
        ];
    }

    /**
     * The events the form chose: null for "all", otherwise the ticked ones.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, string>|null
     */
    protected function chosenEvents(array $data): ?array
    {
        if ($this->availableEvents() === [] || ($data['scope'] ?? 'all') !== 'pick') {
            return null;
        }

        $events = [];

        foreach (array_keys($this->availableEvents()) as $index => $group) {
            $events = [...$events, ...(array) ($data["events_{$index}"] ?? [])];
        }

        if ($events === []) {
            throw ValidationException::withMessages([
                'mountedActions.0.data.scope' => __('filament-account::webhooks.form.events_none'),
            ]);
        }

        return array_values(array_unique($events));
    }

    /**
     * Sends a test to an address that is not saved yet (the dialog's own button).
     *
     * @param  array<string, mixed>  $data
     */
    protected function testUnsaved(array $data, ?Webhook $webhook = null): void
    {
        $secret = $webhook?->secret ?? (string) ($data['secret'] ?? WebhookSender::newSecret());

        $result = WebhookSender::send(
            (string) $data['url'],
            $secret,
            'webhook.test',
            (string) Str::ulid(),
            WebhookSender::envelope('webhook.test', ['message' => 'Test event from '.Account::brand()]),
        );

        $this->notifyTest($result['status'], $result['ok']);
    }

    public function addWebhookAction(): Action
    {
        return Action::make('addWebhook')
            ->label(__('filament-account::webhooks.add'))
            ->icon(Heroicon::OutlinedPlus)
            ->disabled(fn (): bool => $this->atLimit())
            ->tooltip(fn (): ?string => $this->atLimit() ? __('filament-account::webhooks.limit_reached', ['limit' => static::limit()]) : null)
            ->modalIcon(Heroicon::OutlinedBolt)
            ->modalHeading(__('filament-account::webhooks.form.heading_add'))
            ->modalDescription(__('filament-account::webhooks.form.description'))
            ->modalSubmitActionLabel(__('filament-account::webhooks.form.submit_add'))
            ->modalWidth(Width::Large)
            ->fillForm(fn (): array => ['scope' => 'all', 'active' => true, 'secret' => WebhookSender::newSecret()])
            ->schema($this->webhookSchema(false))
            ->extraModalFooterActions(fn (Action $action): array => [
                $action->makeModalSubmitAction('addWebhookTest', ['test' => true])
                    ->label(__('filament-account::webhooks.form.test'))
                    ->icon(Heroicon::OutlinedPaperAirplane),
            ])
            ->action(function (array $data, array $arguments, Action $action): void {
                $events = $this->chosenEvents($data);

                if ($arguments['test'] ?? false) {
                    $this->testUnsaved($data);
                    $action->halt();
                }

                if ($this->atLimit()) {
                    Notification::make()->danger()->title(__('filament-account::webhooks.limit_reached', ['limit' => static::limit()]))->send();
                    $action->halt();
                }

                $user = $this->user();

                $webhook = Webhook::query()->create([
                    'user_type' => $user->getMorphClass(),
                    'user_id' => $user->getKey(),
                    'url' => $data['url'],
                    'description' => filled($data['description'] ?? null) ? $data['description'] : null,
                    'events' => $events,
                    'secret' => (string) ($data['secret'] ?? WebhookSender::newSecret()),
                    'is_active' => (bool) ($data['active'] ?? true),
                    'paused_reason' => ($data['active'] ?? true) ? null : 'manual',
                ]);

                Account::log($user, 'webhooks.created', ['host' => $webhook->host()]);

                $this->replaceMountedAction('newSecret', ['id' => $webhook->getKey(), 'fresh' => false]);
            });
    }

    public function editWebhookAction(): Action
    {
        return Action::make('editWebhook')
            ->modalIcon(Heroicon::OutlinedBolt)
            ->modalHeading(__('filament-account::webhooks.form.heading_edit'))
            ->modalDescription(__('filament-account::webhooks.form.description'))
            ->modalSubmitActionLabel(__('filament-account::webhooks.form.submit_edit'))
            ->modalWidth(Width::Large)
            ->fillForm(function (array $arguments): array {
                $webhook = $this->findWebhook($arguments['id'] ?? 0);
                $data = [
                    'url' => $webhook->url,
                    'description' => $webhook->description,
                    'scope' => $webhook->events === null ? 'all' : 'pick',
                    'active' => $webhook->is_active,
                ];

                foreach (array_values($this->availableEvents()) as $index => $events) {
                    $data["events_{$index}"] = array_values(array_intersect($webhook->events ?? [], array_keys($events)));
                }

                return $data;
            })
            ->schema($this->webhookSchema(true))
            ->extraModalFooterActions(fn (Action $action): array => [
                $action->makeModalSubmitAction('editWebhookTest', ['test' => true])
                    ->label(__('filament-account::webhooks.form.test'))
                    ->icon(Heroicon::OutlinedPaperAirplane),
            ])
            ->action(function (array $data, array $arguments, Action $action): void {
                $webhook = $this->findWebhook($arguments['id'] ?? 0);
                $events = $this->chosenEvents($data);

                if ($arguments['test'] ?? false) {
                    $this->testUnsaved($data, $webhook);
                    $action->halt();
                }

                $active = (bool) ($data['active'] ?? true);

                $webhook->forceFill([
                    'url' => $data['url'],
                    'description' => filled($data['description'] ?? null) ? $data['description'] : null,
                    'events' => $events,
                    'is_active' => $active,
                    'paused_reason' => $active ? null : ($webhook->paused_reason ?? 'manual'),
                    'consecutive_failures' => $active && ! $webhook->is_active ? 0 : $webhook->consecutive_failures,
                ])->save();

                Account::log($this->user(), 'webhooks.updated', ['host' => $webhook->host()]);

                Notification::make()->success()->title(__('filament-account::webhooks.saved'))->send();
            });
    }

    // Secret -----------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected function secretView(array $arguments): View
    {
        return view('filament-account::pages.partials.webhooks-secret', [
            'secret' => $this->findWebhook($arguments['id'] ?? 0)->secret,
        ]);
    }

    public function revealSecretAction(): Action
    {
        return Action::make('revealSecret')
            ->modalIcon(Heroicon::OutlinedKey)
            ->modalHeading(__('filament-account::webhooks.secret_modal.heading'))
            ->modalDescription(__('filament-account::webhooks.secret_modal.description'))
            ->modalWidth(Width::Large)
            ->modalContent(fn (array $arguments) => $this->secretView($arguments))
            ->modalSubmitActionLabel(__('filament-account::webhooks.secret_modal.done'))
            ->modalCancelAction(false)
            ->mountUsing(function (array $arguments): void {
                Account::log($this->user(), 'webhooks.secret_viewed', ['host' => $this->findWebhook($arguments['id'] ?? 0)->host()]);
            })
            ->action(fn () => null);
    }

    /**
     * The secret just made (a new webhook or another secret): not asked again.
     */
    public function newSecretAction(): Action
    {
        return Action::make('newSecret')
            ->modalIcon(Heroicon::OutlinedCheckCircle)
            ->modalIconColor('success')
            ->modalHeading(__('filament-account::webhooks.secret_modal.heading'))
            ->modalDescription(fn (array $arguments): string => __('filament-account::webhooks.secret_modal.'.(($arguments['fresh'] ?? false) ? 'new_description' : 'description')))
            ->modalWidth(Width::Large)
            ->modalContent(fn (array $arguments) => $this->secretView($arguments))
            ->modalSubmitActionLabel(__('filament-account::webhooks.secret_modal.done'))
            ->modalCancelAction(false)
            ->closeModalByClickingAway(false)
            ->action(fn () => null);
    }

    public function regenerateSecretAction(): Action
    {
        return Action::make('regenerateSecret')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedArrowPath)
            ->modalHeading(__('filament-account::webhooks.regenerate_modal.heading'))
            ->modalDescription(__('filament-account::webhooks.regenerate_modal.description'))
            ->modalSubmitActionLabel(__('filament-account::webhooks.regenerate_modal.submit'))
            ->action(function (array $arguments): void {
                $webhook = $this->findWebhook($arguments['id'] ?? 0);

                $webhook->forceFill(['secret' => WebhookSender::newSecret()])->save();
                Account::log($this->user(), 'webhooks.secret_regenerated', ['host' => $webhook->host()]);

                $this->replaceMountedAction('newSecret', ['id' => $webhook->getKey(), 'fresh' => true]);
            });
    }

    // Delete -----------------------------------------------------------------------

    public function deleteWebhookAction(): Action
    {
        return Action::make('deleteWebhook')
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading(__('filament-account::webhooks.delete_modal.heading'))
            ->modalDescription(fn (array $arguments): string => __('filament-account::webhooks.delete_modal.description', [
                'url' => $this->findWebhook($arguments['id'] ?? 0)->url,
            ]))
            ->modalSubmitActionLabel(__('filament-account::webhooks.delete_modal.submit'))
            ->action(function (array $arguments): void {
                $webhook = $this->findWebhook($arguments['id'] ?? 0);
                $host = $webhook->host();

                $webhook->delete();
                Account::log($this->user(), 'webhooks.deleted', ['host' => $host]);

                Notification::make()->success()->title(__('filament-account::webhooks.delete_modal.done'))->send();
            });
    }

    // Deliveries ---------------------------------------------------------------------

    public function deliveriesAction(): Action
    {
        return Action::make('deliveries')
            ->slideOver()
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalHeading(__('filament-account::webhooks.deliveries.heading'))
            ->modalDescription(fn (array $arguments): string => $this->findWebhook($arguments['id'] ?? 0)->url)
            ->modalContent(fn (array $arguments) => view('filament-account::pages.partials.webhooks-deliveries', [
                ...$this->deliveriesData($arguments['id'] ?? 0),
                'page' => $this,
            ]))
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->mountUsing(fn () => $this->showDeliveries());
    }
}
