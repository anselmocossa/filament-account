<?php

namespace Filament\Account\Pages;

use Filament\Account\Account;
use Filament\Account\ApiKeys\ApiKeyManager;
use Filament\Account\Models\ApiKey;
use Filament\Account\Models\Webhook;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Keys that let a program use the API for the person, on Sanctum tokens:
 * create (validity, permissions per resource, IPs), show once, renew, revoke.
 */
class ApiKeys extends AccountPage
{
    protected static string $key = 'api_keys';

    protected static string $group = 'developers';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament-account::pages.api-keys';

    public static function canAccess(): bool
    {
        return parent::canAccess() && ApiKeyManager::available(Account::user());
    }

    public static function getNavigationBadge(): ?string
    {
        $user = Account::user();

        if ($user === null || ! ApiKeyManager::available($user)) {
            return null;
        }

        try {
            $count = ApiKeyManager::keysOf($user)->count();
        } catch (Throwable) {
            return null;
        }

        return $count > 0 ? (string) $count : null;
    }

    protected function identityActions(): array
    {
        return ['createKey', 'renewKey', 'revokeKey', 'revokeAllKeys'];
    }

    // Data ------------------------------------------------------------------

    /**
     * @return Collection<int, ApiKey>
     */
    public function keys(): Collection
    {
        return ApiKeyManager::keysOf($this->user())->with('token')->latest()->get();
    }

    public function atLimit(): bool
    {
        return ApiKeyManager::keysOf($this->user())->count() >= ApiKeyManager::limit();
    }

    /**
     * What the table shows for each key.
     *
     * @return array<int, array<string, mixed>>
     */
    public function rows(): array
    {
        $resources = ApiKeyManager::resources();
        $warning = (int) Account::option('api_keys.warning_days', 14);
        $prefix = ApiKeyManager::prefix();

        return $this->keys()->map(function (ApiKey $key) use ($resources, $warning, $prefix): array {
            $token = $key->token;
            $permissions = (array) ($key->permissions ?? []);
            $mixed = count(array_unique($permissions)) > 1;
            $expires = $token->expires_at;
            $expired = $expires !== null && $expires->isPast();
            $soon = $expires !== null && ! $expired && $expires->lte(now()->addDays($warning));

            return [
                'id' => $key->getKey(),
                'name' => $token->name,
                'hint' => $prefix.'••••'.$key->hint,
                'level' => $permissions === []
                    ? __('filament-account::api_keys.all_permissions')
                    : __('filament-account::api_keys.summary_levels.'.(in_array('write', $permissions, true) ? 'write' : 'read')),
                'resources' => collect($permissions)
                    ->map(fn (string $level, string $resource): string => ($resources[$resource]['label'] ?? $resource)
                        .($mixed && $level === 'read' ? ' ('.__('filament-account::api_keys.read_only').')' : ''))
                    ->implode(', '),
                'last_used' => $token->last_used_at?->diffForHumans() ?? __('filament-account::api_keys.never_used'),
                'last_ip' => $key->last_used_ip,
                'used' => $token->last_used_at !== null,
                'expires' => $expires?->format('d/m/Y'),
                'expires_human' => $expires === null
                    ? __('filament-account::api_keys.no_expiry')
                    : ($expired ? __('filament-account::api_keys.expired') : $expires->diffForHumans()),
                'soon' => $soon || $expired,
                'soon_label' => $expired
                    ? __('filament-account::api_keys.expired')
                    : trans_choice('filament-account::api_keys.expires_in_days', max(1, (int) ceil(now()->diffInDays($expires, false)))),
                'ips' => (array) ($key->allowed_ips ?? []),
            ];
        })->all();
    }

    /**
     * Counts for the right-hand column.
     *
     * @return array{active: int, expiring: int, webhooks: int}
     */
    public function counts(): array
    {
        $user = $this->user();

        return [
            'active' => ApiKeyManager::keysOf($user)->count(),
            'expiring' => ApiKeyManager::keysOf($user)
                ->whereHas('token', fn ($query) => $query->where('expires_at', '>', now())->where('expires_at', '<=', now()->addDays(30)))
                ->count(),
            'webhooks' => Account::pageEnabled('webhooks')
                ? Webhook::query()->where('user_type', $user->getMorphClass())->where('user_id', $user->getKey())->count()
                : 0,
        ];
    }

    /**
     * The curl example of "Use the API".
     */
    public function curlExample(): string
    {
        $base = rtrim((string) Account::option('api_keys.base_url'), '/');
        $path = array_key_first(ApiKeyManager::resources());
        $hint = $this->keys()->first()?->hint;

        return 'curl '.$base.($path === null ? '' : '/'.$path)." \\\n"
            .'  -H "Authorization: Bearer '.ApiKeyManager::prefix().'…'.$hint."\" \\\n"
            .'  -H "Accept: application/json"';
    }

    protected function findKey(mixed $id): ApiKey
    {
        return ApiKeyManager::keysOf($this->user())->with('token')->findOrFail($id);
    }

    // Actions -----------------------------------------------------------------

    /**
     * @return array<string, string>
     */
    protected function validityOptions(): array
    {
        $default = (int) Account::option('api_keys.default_days', 90);
        $options = [];

        foreach ([7, 30, 90, 365] as $days) {
            $options[(string) $days] = __('filament-account::api_keys.form.'.match ($days) {
                7 => 'days_7',
                30 => 'days_30',
                90 => 'days_90',
                default => 'year_1',
            });
        }

        if (! isset($options[(string) $default]) && $default > 0) {
            $options[(string) $default] = __('filament-account::api_keys.form.days_n', ['count' => $default]);
            ksort($options, SORT_NUMERIC);
        }

        $options['custom'] = __('filament-account::api_keys.form.custom');

        if ((bool) Account::option('api_keys.allow_without_expiry', false)) {
            $options['none'] = __('filament-account::api_keys.form.none');
        }

        return $options;
    }

    public function createKeyAction(): Action
    {
        $user = $this->user();
        $resources = ApiKeyManager::resources();
        $cap = ApiKeyManager::cap($user);
        $allowNone = (bool) Account::option('api_keys.allow_without_expiry', false);
        $warning = (int) Account::option('api_keys.warning_days', 14);

        $permissions = [];

        foreach ($resources as $resource => $details) {
            $permissions[] = Flex::make([
                Text::make(new HtmlString(
                    '<span class="fi-account-perm-label">'.e($details['label']).'</span>'
                    .($details['description'] !== '' ? '<span class="fi-account-perm-description">'.e($details['description']).'</span>' : '')
                )),
                ToggleButtons::make("permissions.{$resource}")
                    ->hiddenLabel()
                    ->options([
                        'none' => __('filament-account::api_keys.levels.none'),
                        'read' => __('filament-account::api_keys.levels.read'),
                        'write' => __('filament-account::api_keys.levels.write'),
                    ])
                    ->default('none')
                    ->inline()
                    ->grouped()
                    ->grow(false)
                    ->disableOptionWhen(fn (string $value): bool => (ApiKeyManager::LEVELS[$value] ?? 0) > ApiKeyManager::LEVELS[$cap[$resource]]),
            ])->verticalAlignment(VerticalAlignment::Center)->extraAttributes(['class' => 'fi-account-perm']);
        }

        return Action::make('createKey')
            ->label(__('filament-account::api_keys.create'))
            ->icon(Heroicon::OutlinedPlus)
            ->disabled(fn (): bool => $this->atLimit())
            ->tooltip(fn (): ?string => $this->atLimit() ? __('filament-account::api_keys.limit_reached', ['limit' => ApiKeyManager::limit()]) : null)
            ->modalIcon(Heroicon::OutlinedKey)
            ->modalHeading(__('filament-account::api_keys.form.heading'))
            ->modalDescription(__('filament-account::api_keys.form.description'))
            ->modalSubmitActionLabel(__('filament-account::api_keys.form.submit'))
            ->modalWidth(Width::Large)
            ->fillForm(fn (): array => [
                'validity' => (string) max(1, (int) Account::option('api_keys.default_days', 90)),
            ])
            ->schema([
                TextInput::make('name')
                    ->label(__('filament-account::api_keys.form.name'))
                    ->helperText(__('filament-account::api_keys.form.name_help'))
                    ->required()
                    ->maxLength(100),
                ToggleButtons::make('validity')
                    ->label(__('filament-account::api_keys.form.validity'))
                    ->options($this->validityOptions())
                    ->inline()
                    ->grouped()
                    ->required()
                    ->live()
                    ->helperText(function (Get $get) use ($allowNone, $warning): string {
                        $value = (string) $get('validity');

                        if ($value === 'none') {
                            return __('filament-account::api_keys.form.no_expiry_note');
                        }

                        if ($value === 'custom') {
                            $date = $get('date');
                            $date = filled($date) ? Carbon::parse($date) : null;
                        } else {
                            $date = now()->addDays((int) $value);
                        }

                        return __('filament-account::api_keys.form.'.($allowNone ? 'expires_on_strict' : 'expires_on'), [
                            'date' => $date?->format('d/m/Y') ?? '...',
                            'days' => $warning,
                        ]);
                    }),
                DatePicker::make('date')
                    ->label(__('filament-account::api_keys.form.date'))
                    ->native(false)
                    ->minDate(now()->addDay())
                    ->live()
                    ->required(fn (Get $get): bool => $get('validity') === 'custom')
                    ->visible(fn (Get $get): bool => $get('validity') === 'custom'),
                ...($resources === [] ? [] : [
                    Text::make(__('filament-account::api_keys.form.permissions'))->weight('medium'),
                    ...$permissions,
                    Text::make(__('filament-account::api_keys.form.permissions_help'))->color('gray')->size('sm'),
                ]),
                TextInput::make('ips')
                    ->label(new HtmlString(e(__('filament-account::api_keys.form.ips')).' <span class="fi-account-muted">'.e(__('filament-account::api_keys.form.optional')).'</span>'))
                    ->placeholder(__('filament-account::api_keys.form.ips_placeholder'))
                    ->helperText(__('filament-account::api_keys.form.ips_help'))
                    ->extraInputAttributes(['class' => 'fi-account-mono'])
                    ->visible((bool) Account::option('api_keys.ip_restriction', true))
                    ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                        $invalid = array_filter(ApiKeyManager::parseIps((string) $value), fn (string $ip): bool => ! ApiKeyManager::validIp($ip));

                        if ($invalid !== []) {
                            $fail(__('filament-account::api_keys.form.ips_invalid', ['ips' => implode(', ', $invalid)]));
                        }
                    }),
            ])
            ->action(function (array $data, Action $action) use ($resources): void {
                $user = $this->user();

                if ($this->atLimit()) {
                    Notification::make()->danger()->title(__('filament-account::api_keys.limit_reached', ['limit' => ApiKeyManager::limit()]))->send();
                    $action->halt();
                }

                $chosen = array_filter((array) ($data['permissions'] ?? []), fn (mixed $level): bool => in_array($level, ['read', 'write'], true));

                if ($resources !== []) {
                    $cap = ApiKeyManager::cap($user);

                    foreach ($chosen as $resource => $level) {
                        if ((ApiKeyManager::LEVELS[$level] ?? 0) > (ApiKeyManager::LEVELS[$cap[$resource] ?? 'none'] ?? 0)) {
                            throw ValidationException::withMessages([
                                "mountedActions.0.data.permissions.{$resource}" => __('filament-account::api_keys.form.above_limit', ['resource' => $resources[$resource]['label'] ?? $resource]),
                            ]);
                        }
                    }

                    if ($chosen === []) {
                        throw ValidationException::withMessages([
                            'mountedActions.0.data.permissions.'.array_key_first($resources) => __('filament-account::api_keys.form.at_least_one'),
                        ]);
                    }
                }

                $validity = (string) ($data['validity'] ?? '');
                $expiresAt = match (true) {
                    $validity === 'none' && (bool) Account::option('api_keys.allow_without_expiry', false) => null,
                    $validity === 'custom' && filled($data['date'] ?? null) => Carbon::parse($data['date'])->endOfDay(),
                    ctype_digit($validity) && (int) $validity > 0 => now()->addDays((int) $validity),
                    default => now()->addDays((int) Account::option('api_keys.default_days', 90)),
                };

                [$key, $plain] = ApiKeyManager::create(
                    $user,
                    (string) $data['name'],
                    $expiresAt,
                    $chosen,
                    ApiKeyManager::parseIps($data['ips'] ?? null),
                );

                Account::log($user, 'api_keys.created', ['name' => $data['name'], 'hint' => $key->hint]);

                $this->replaceMountedAction('showKey', [
                    'plain' => $plain,
                    'name' => (string) $data['name'],
                    'validity' => $expiresAt?->format('d/m/Y') ?? __('filament-account::api_keys.no_expiry'),
                    'permissions' => $this->describePermissions($chosen),
                ]);
            });
    }

    /**
     * "Sales and Reports (read)" for the "key created" dialog.
     *
     * @param  array<string, string>  $permissions
     */
    protected function describePermissions(array $permissions): string
    {
        if ($permissions === []) {
            return __('filament-account::api_keys.all_permissions');
        }

        $resources = ApiKeyManager::resources();

        return collect($permissions)
            ->groupBy(fn (string $level): string => $level, preserveKeys: true)
            ->map(fn ($group, string $level): string => __('filament-account::api_keys.created.with_level', [
                'resources' => $this->joinLabels($group->keys()->map(fn (string $resource): string => $resources[$resource]['label'] ?? $resource)->all()),
                'level' => mb_strtolower(__('filament-account::api_keys.levels.'.$level)),
            ]))
            ->implode(', ');
    }

    /**
     * @param  array<int, string>  $labels
     */
    protected function joinLabels(array $labels): string
    {
        if (count($labels) < 2) {
            return implode('', $labels);
        }

        $last = array_pop($labels);

        return implode(', ', $labels).__('filament-account::api_keys.created.and').$last;
    }

    public function showKeyAction(): Action
    {
        return Action::make('showKey')
            ->modalIcon(Heroicon::OutlinedCheckCircle)
            ->modalIconColor('success')
            ->modalHeading(__('filament-account::api_keys.created.heading'))
            ->modalDescription(__('filament-account::api_keys.created.description'))
            ->modalWidth(Width::Large)
            ->modalContent(fn (array $arguments) => view('filament-account::pages.partials.api-keys-created', $arguments))
            ->modalSubmitActionLabel(__('filament-account::api_keys.created.done'))
            ->modalCancelAction(false)
            ->closeModalByClickingAway(false)
            ->closeModalByEscaping(false)
            ->action(fn () => null);
    }

    public function renewKeyAction(): Action
    {
        return Action::make('renewKey')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedArrowPath)
            ->modalHeading(__('filament-account::api_keys.renew_modal.heading'))
            ->modalDescription(fn (array $arguments): string => __('filament-account::api_keys.renew_modal.description', [
                'name' => $this->findKey($arguments['key'] ?? 0)->token->name,
                'date' => now()->addDays((int) Account::option('api_keys.default_days', 90))->format('d/m/Y'),
            ]))
            ->modalSubmitActionLabel(__('filament-account::api_keys.renew_modal.submit'))
            ->action(function (array $arguments): void {
                $key = $this->findKey($arguments['key'] ?? 0);
                $expiresAt = ApiKeyManager::renew($key);

                Account::log($this->user(), 'api_keys.renewed', ['name' => $key->token->name, 'date' => $expiresAt->format('d/m/Y')]);

                Notification::make()->success()->title(__('filament-account::api_keys.renew_modal.done'))->send();
            });
    }

    public function revokeKeyAction(): Action
    {
        return Action::make('revokeKey')
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading(__('filament-account::api_keys.revoke_modal.heading'))
            ->modalDescription(fn (array $arguments): string => __('filament-account::api_keys.revoke_modal.description', [
                'name' => $this->findKey($arguments['key'] ?? 0)->token->name,
            ]))
            ->modalSubmitActionLabel(__('filament-account::api_keys.revoke_modal.submit'))
            ->action(function (array $arguments): void {
                $key = $this->findKey($arguments['key'] ?? 0);
                $name = (string) $key->token->name;

                ApiKeyManager::revoke($key);
                Account::log($this->user(), 'api_keys.revoked', ['name' => $name]);

                Notification::make()->success()->title(__('filament-account::api_keys.revoke_modal.done'))->send();
            });
    }

    public function revokeAllKeysAction(): Action
    {
        return Action::make('revokeAllKeys')
            ->label(__('filament-account::api_keys.revoke_all'))
            ->color('danger')
            ->outlined()
            ->requiresConfirmation()
            ->modalHeading(__('filament-account::api_keys.revoke_all_modal.heading'))
            ->modalDescription(__('filament-account::api_keys.revoke_all_modal.description'))
            ->modalSubmitActionLabel(__('filament-account::api_keys.revoke_all_modal.submit'))
            ->action(function (): void {
                $keys = ApiKeyManager::keysOf($this->user())->with('token')->get();

                $keys->each(fn (ApiKey $key) => ApiKeyManager::revoke($key));
                Account::log($this->user(), 'api_keys.revoked_all', ['count' => $keys->count()]);

                Notification::make()->success()->title(__('filament-account::api_keys.revoke_all_modal.done'))->send();
            });
    }
}
