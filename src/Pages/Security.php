<?php

namespace Filament\Account\Pages;

use Closure;
use Filament\Account\Account;
use Filament\Account\Auth\SmsAuthentication;
use Filament\Account\Auth\TrustedDevices;
use Filament\Account\Models\Activity as ActivityModel;
use Filament\Account\Models\Device;
use Filament\Account\Models\TrustedDevice;
use Filament\Account\Security\SecurityCheck;
use Filament\Account\Security\SecurityCheckup;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\Actions\DisableAppAuthenticationAction;
use Filament\Auth\MultiFactor\App\Actions\RegenerateAppAuthenticationRecoveryCodesAction;
use Filament\Auth\MultiFactor\App\Actions\SetUpAppAuthenticationAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\Actions\DisableEmailAuthenticationAction;
use Filament\Auth\MultiFactor\Email\Actions\SetUpEmailAuthenticationAction;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use ReflectionClass;
use Spatie\LaravelPasskeys\Livewire\PasskeysComponent;
use Throwable;

/**
 * Security check-up, ways to sign in, two-step verification, devices with a
 * session, recent activity and the identity confirmation.
 */
class Security extends AccountPage
{
    protected static string $key = 'security';

    protected static string $group = 'personal';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament-account::pages.security';

    protected function identityActions(): array
    {
        return [
            'enableSms',
            'disableSms',
            'endOtherSessions',
            ...(static::nativeActionAsksPassword(SetUpAppAuthenticationAction::class) ? [] : ['setUpAppAuthentication']),
            ...(static::nativeActionAsksPassword(SetUpEmailAuthenticationAction::class) ? [] : ['setUpEmailAuthentication']),
        ];
    }

    /**
     * Newer Filament versions ask for the password inside their own set-up
     * action: then ours is not asked as well.
     */
    protected static function nativeActionAsksPassword(string $class): bool
    {
        static $cache = [];

        if (! array_key_exists($class, $cache)) {
            try {
                $cache[$class] = str_contains((string) file_get_contents((string) (new ReflectionClass($class))->getFileName()), 'currentPassword(');
            } catch (Throwable) {
                $cache[$class] = false;
            }
        }

        return $cache[$class];
    }

    /**
     * A dot on "Security" in the account menu while something is missing.
     */
    public static function getNavigationBadge(): ?string
    {
        $user = Account::user();

        if ($user === null) {
            return null;
        }

        ['done' => $done, 'total' => $total] = SecurityCheckup::score($user);

        return $done < $total ? (string) ($total - $done) : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('filament-account::security.checkup.badge_tooltip');
    }

    // Check-up ----------------------------------------------------------------

    /**
     * @return \Illuminate\Support\Collection<int, SecurityCheck>
     */
    public function checks(): \Illuminate\Support\Collection
    {
        return SecurityCheckup::for($this->user());
    }

    public function configureAppAction(): Action
    {
        return Action::make('configureApp')
            ->label(__('filament-account::security.checkup.app.action'))
            ->size('sm')
            ->action(fn () => $this->replaceMountedAction('setUpAppAuthentication'));
    }

    // Password ----------------------------------------------------------------

    public function passwordChangedAt(): ?string
    {
        $date = Account::settings($this->user())->password_changed_at;

        return $date?->format('d/m/Y');
    }

    protected function passwordRule(): Password
    {
        $rule = Account::option('security.password_rule');

        if ($rule instanceof Closure) {
            $rule = $rule();
        }

        return $rule instanceof Password ? $rule : Password::default();
    }

    protected function passwordMinimum(): int
    {
        try {
            return (int) Closure::bind(fn () => $this->min, $this->passwordRule(), Password::class)();
        } catch (Throwable) {
            return 8;
        }
    }

    protected function passwordChecksUncompromised(): bool
    {
        try {
            return (bool) Closure::bind(fn () => $this->uncompromised, $this->passwordRule(), Password::class)();
        } catch (Throwable) {
            return false;
        }
    }

    public function changePasswordAction(): Action
    {
        $minimum = $this->passwordMinimum();
        $others = $this->otherDevices();

        return Action::make('changePassword')
            ->label(__('filament-account::security.password.change'))
            ->color('gray')
            ->size('sm')
            ->modalIcon(Heroicon::OutlinedLockClosed)
            ->modalHeading(__('filament-account::security.password.heading'))
            ->modalDescription(__('filament-account::security.password.description'))
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel(__('filament-account::security.password.submit'))
            ->schema([
                TextInput::make('current_password')
                    ->label(__('filament-account::security.password.current'))
                    ->password()
                    ->revealable()
                    ->autocomplete('current-password')
                    ->required()
                    ->currentPassword(guard: Filament::getAuthGuard()),
                TextInput::make('password')
                    ->label(__('filament-account::security.password.new'))
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->required()
                    ->rule($this->passwordRule())
                    ->different('current_password')
                    ->live(debounce: 400)
                    ->belowContent(fn (Get $get): HtmlString => $this->passwordMeter((string) $get('password'), $minimum)),
                TextInput::make('password_confirmation')
                    ->label(__('filament-account::security.password.repeat'))
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->required()
                    ->same('password'),
                Checkbox::make('end_other_sessions')
                    ->label(__('filament-account::security.password.end_others'))
                    ->helperText($others->isEmpty() ? null : $others->map(fn (Device $device): string => $device->agent()->label())->unique()->join(', ', ' '.__('filament-account::profile.contacts.and').' '))
                    ->default(true)
                    ->visible($others->isNotEmpty()),
            ])
            ->action(function (array $data): void {
                $user = $this->user();
                $guard = Filament::getAuthGuard();

                $user->forceFill(['password' => Hash::make((string) $data['password'])])->save();
                Account::settings($user)->forceFill(['password_changed_at' => now()])->save();

                // Keeps this session signed in under AuthenticateSession.
                if (request()->hasSession()) {
                    request()->session()->put(['password_hash_'.$guard => $user->getAuthPassword()]);
                }

                $ended = ($data['end_other_sessions'] ?? false) ? Account::endSessions($user, exceptCurrent: true) : 0;

                Account::log($user, 'security.password_changed', ['ended' => $ended]);

                Notification::make()->success()->title(__('filament-account::security.password.changed'))->send();
            });
    }

    protected function passwordMeter(string $password, int $minimum): HtmlString
    {
        $length = mb_strlen($password);
        $lettersAndNumbers = preg_match('/\pL/u', $password) && preg_match('/\pN/u', $password);
        $checks = [
            [$length >= $minimum, __('filament-account::security.password.rule_length', ['count' => $length, 'min' => $minimum])],
            [$lettersAndNumbers, __('filament-account::security.password.rule_mix')],
        ];

        if ($this->passwordChecksUncompromised()) {
            $checks[] = [null, __('filament-account::security.password.rule_leaks')];
        }

        $score = $password === '' ? 0 : min(4, (int) ($length >= $minimum) + (int) $lettersAndNumbers + (int) ($length >= $minimum + 4) + (int) (bool) preg_match('/[^\pL\pN]/u', $password));

        $html = '<div class="fi-account-meter fi-account-meter-'.$score.'" aria-hidden="true">'.str_repeat('<span></span>', 4).'</div><ul class="fi-account-rules">';

        foreach ($checks as [$ok, $text]) {
            $state = $ok === null ? 'info' : ($ok ? 'ok' : 'todo');
            $html .= '<li class="fi-account-rule-'.$state.'">'.e($text).'</li>';
        }

        return new HtmlString($html.'</ul>');
    }

    // Passkeys (spatie/laravel-passkeys, when installed) ----------------------------

    public function passkeysAvailable(): bool
    {
        return (bool) Account::option('security.passkeys', true)
            && class_exists(PasskeysComponent::class)
            && method_exists($this->user(), 'passkeys');
    }

    public function passkeyCount(): int
    {
        return $this->passkeysAvailable() ? $this->user()->passkeys()->count() : 0;
    }

    public function managePasskeysAction(): Action
    {
        return Action::make('managePasskeys')
            ->label(fn (): string => __($this->passkeyCount() === 0 ? 'filament-account::security.passkeys.add' : 'filament-account::security.passkeys.manage'))
            ->icon(fn (): ?Heroicon => $this->passkeyCount() === 0 ? Heroicon::Plus : null)
            ->color('gray')
            ->size('sm')
            ->modalHeading(__('filament-account::security.passkeys.heading'))
            ->modalDescription(__('filament-account::security.passkeys.description'))
            ->modalWidth(Width::Large)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('filament-account::account.actions.close'))
            ->schema(fn (): array => [
                Livewire::make(PasskeysComponent::class),
            ]);
    }

    // Two steps -----------------------------------------------------------------

    public function appProvider(): ?AppAuthentication
    {
        return SecurityCheckup::appProvider();
    }

    public function emailProvider(): ?EmailAuthentication
    {
        foreach (Filament::getCurrentOrDefaultPanel()?->getMultiFactorAuthenticationProviders() ?? [] as $provider) {
            if ($provider instanceof EmailAuthentication) {
                return $provider;
            }
        }

        return null;
    }

    public function smsProvider(): ?SmsAuthentication
    {
        $provider = Filament::getCurrentOrDefaultPanel()?->getMultiFactorAuthenticationProviders()[SmsAuthentication::ID] ?? null;

        return $provider instanceof SmsAuthentication ? $provider : null;
    }

    public function hasTwoSteps(): bool
    {
        return $this->appProvider() !== null || $this->emailProvider() !== null || $this->smsProvider() !== null;
    }

    public function recoveryCodesLeft(): int
    {
        return count(Account::settings($this->user())->app_authentication_recovery_codes ?? []);
    }

    public function setUpAppAuthenticationAction(): Action
    {
        return SetUpAppAuthenticationAction::make($this->appProvider())
            ->label(__('filament-account::security.two_steps.set_up'))
            ->button()
            ->color('gray')
            ->size('sm')
            ->icon(null)
            ->after(fn () => $this->afterTwoStepsChanged('security.app_enabled'));
    }

    public function disableAppAuthenticationAction(): Action
    {
        return DisableAppAuthenticationAction::make($this->appProvider())
            ->label(__('filament-account::security.two_steps.disable'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->after(fn () => $this->afterTwoStepsChanged('security.app_disabled'));
    }

    public function regenerateAppAuthenticationRecoveryCodesAction(): Action
    {
        return RegenerateAppAuthenticationRecoveryCodesAction::make($this->appProvider())
            ->label(__('filament-account::security.recovery.regenerate'))
            ->link()
            ->color('gray')
            ->icon(null)
            ->after(fn () => $this->afterTwoStepsChanged('security.recovery_codes_regenerated'));
    }

    public function setUpEmailAuthenticationAction(): Action
    {
        return SetUpEmailAuthenticationAction::make($this->emailProvider())
            ->label(__('filament-account::security.two_steps.set_up'))
            ->button()
            ->color('gray')
            ->size('sm')
            ->icon(null)
            ->after(fn () => $this->afterTwoStepsChanged('security.email_enabled'));
    }

    public function disableEmailAuthenticationAction(): Action
    {
        return DisableEmailAuthenticationAction::make($this->emailProvider())
            ->label(__('filament-account::security.two_steps.disable'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->after(fn () => $this->afterTwoStepsChanged('security.email_disabled'));
    }

    public function enableSmsAction(): Action
    {
        return Action::make('enableSms')
            ->label(__('filament-account::security.two_steps.set_up'))
            ->color('gray')
            ->size('sm')
            ->action(function (): void {
                $user = $this->user();
                $sms = $this->smsProvider();

                if ($sms === null) {
                    return;
                }

                if ($sms->phone($user) === null) {
                    $this->redirect(Profile::getUrl(['action' => 'addPhone']), navigate: true);

                    return;
                }

                $sms->enable($user);
                $this->afterTwoStepsChanged('security.sms_enabled');
            });
    }

    public function disableSmsAction(): Action
    {
        return Action::make('disableSms')
            ->label(__('filament-account::security.two_steps.disable'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->requiresConfirmation()
            ->modalHeading(__('filament-account::security.sms.disable_heading'))
            ->modalDescription(__('filament-account::security.sms.disable_description'))
            ->action(function (): void {
                $this->smsProvider()?->disable($this->user());
                $this->afterTwoStepsChanged('security.sms_disabled');
            });
    }

    public function changeSmsNumberAction(): Action
    {
        return Action::make('changeSmsNumber')
            ->label(__('filament-account::security.sms.change_number'))
            ->icon(Heroicon::OutlinedDevicePhoneMobile)
            ->url(fn (): string => Profile::getUrl());
    }

    protected function afterTwoStepsChanged(string $event): void
    {
        Account::forgetSettings();
        Account::log($this->user(), $event);
    }

    public function trustsDevices(): bool
    {
        return TrustedDevices::allowedFor($this->user());
    }

    public function toggleTrustedDevices(): void
    {
        $user = $this->user();
        $settings = Account::settings($user);
        $preferences = $settings->preferences ?? [];
        $preferences['trust_devices'] = ! ($preferences['trust_devices'] ?? true);
        $settings->forceFill(['preferences' => $preferences])->save();

        if (! $preferences['trust_devices']) {
            TrustedDevice::query()
                ->where('user_type', $user->getMorphClass())
                ->where('user_id', $user->getKey())
                ->delete();
        }

        Account::log($user, $preferences['trust_devices'] ? 'security.trusted_devices_on' : 'security.trusted_devices_off');
    }

    // Devices -------------------------------------------------------------------

    /**
     * @return Collection<int, Device>
     */
    public function devices(): Collection
    {
        $user = $this->user();

        return Device::query()
            ->with('trustedDevice')
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->active()
            ->latest('last_active_at')
            ->get()
            ->sortByDesc(fn (Device $device): bool => $device->isCurrent())
            ->values();
    }

    /**
     * @return Collection<int, Device>
     */
    public function otherDevices(): Collection
    {
        return $this->devices()->reject(fn (Device $device): bool => $device->isCurrent())->values();
    }

    public function deviceDescription(Device $device): string
    {
        $when = match (true) {
            $device->isCurrent() => __('filament-account::security.devices.active_now'),
            $device->last_active_at === null => null,
            $device->isIdle() => $device->last_active_at->format('d/m/Y'),
            default => $device->last_active_at->diffForHumans(),
        };

        return collect([
            $device->location,
            $device->ip_address,
            $when,
            $device->isTrusted() ? __('filament-account::security.devices.no_second_step') : null,
        ])->filter()->join(' · ');
    }

    protected function findDevice(mixed $id): Device
    {
        $user = $this->user();

        return Device::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->findOrFail($id);
    }

    public function endDeviceAction(): Action
    {
        return Action::make('endDevice')
            ->label(__('filament-account::security.devices.end'))
            ->color('gray')
            ->size('sm')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedArrowRightStartOnRectangle)
            ->modalHeading(fn (array $arguments): string => __('filament-account::security.devices.end_heading', ['device' => $this->findDevice($arguments['device'] ?? null)->agent()->label()]))
            ->modalDescription(__('filament-account::security.devices.end_description'))
            ->modalSubmitActionLabel(__('filament-account::security.devices.end'))
            ->action(function (array $arguments): void {
                $device = $this->findDevice($arguments['device'] ?? null);

                if ($device->isCurrent()) {
                    return;
                }

                Account::endDevice($device);
                $device->trustedDevice?->delete();
                Account::log($this->user(), 'security.session_ended', ['device' => $device->agent()->label()]);
            });
    }

    public function endOtherSessionsAction(): Action
    {
        return Action::make('endOtherSessions')
            ->label(__('filament-account::security.devices.end_others'))
            ->color('danger')
            ->outlined()
            ->size('sm')
            ->visible(fn (): bool => $this->otherDevices()->isNotEmpty())
            ->modalIcon(Heroicon::OutlinedArrowRightStartOnRectangle)
            ->modalIconColor('danger')
            ->modalHeading(__('filament-account::security.devices.end_others'))
            ->modalDescription(fn (): string => __('filament-account::security.devices.end_others_description', [
                'devices' => $this->otherDevices()->map(fn (Device $device): string => $device->agent()->label())->unique()->join(', ', ' '.__('filament-account::profile.contacts.and').' '),
            ]))
            ->modalWidth(Width::Medium)
            ->modalSubmitActionLabel(__('filament-account::security.devices.end_others_submit'))
            ->schema([
                TextInput::make('password')
                    ->label(__('filament-account::account.identity.password'))
                    ->password()
                    ->revealable()
                    ->required(),
            ])
            ->action(function (array $data): void {
                $user = $this->user();

                if (! Hash::check((string) $data['password'], (string) $user->getAuthPassword())) {
                    throw ValidationException::withMessages(['mountedActions.0.data.password' => __('filament-account::account.identity.wrong')]);
                }

                try {
                    Filament::auth()->logoutOtherDevices((string) $data['password']); /** @phpstan-ignore-line */
                    if (request()->hasSession()) {
                        request()->session()->put(['password_hash_'.Filament::getAuthGuard() => $user->refresh()->getAuthPassword()]);
                    }
                } catch (Throwable) {
                    // Guards without logoutOtherDevices: the sessions below still end.
                }

                $ended = Account::endSessions($user, exceptCurrent: true);
                Account::log($user, 'security.other_sessions_ended', ['count' => $ended]);

                Notification::make()->success()->title(trans_choice('filament-account::security.devices.ended', $ended, ['count' => $ended]))->send();
            });
    }

    // Summary -----------------------------------------------------------------

    /**
     * @return Collection<int, ActivityModel>
     */
    public function recentActivity(): Collection
    {
        $user = $this->user();

        return ActivityModel::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->whereNot('event', 'access.signed_out')
            ->latest('created_at')
            ->latest('id')
            ->limit(5)
            ->get();
    }

    /**
     * The short line of the summary: "Signed in on Chrome", "Failed sign-in, Nampula".
     */
    public function recentLabel(ActivityModel $activity): string
    {
        $browser = $activity->agent()->browser;

        return match (true) {
            $activity->event === 'access.signed_in' && filled($browser) => __('filament-account::security.recent.signed_in', ['browser' => $browser]),
            $activity->event === 'access.failed' && filled($activity->location) => __('filament-account::security.recent.failed', ['location' => $activity->location]),
            default => $activity->description(),
        };
    }

    public function activityWhen(ActivityModel $activity): string
    {
        $date = $activity->created_at;

        return match (true) {
            $date === null => '',
            $date->gt(now()->subDay()) => $date->diffForHumans(short: false),
            $date->isYesterday() => __('filament-account::security.recent.yesterday'),
            default => $date->format('d/m'),
        };
    }

    public function activityIcon(ActivityModel $activity): Heroicon
    {
        return match (true) {
            $activity->is_suspicious => Heroicon::OutlinedExclamationTriangle,
            $activity->event === 'access.signed_in' => Heroicon::OutlinedArrowRightEndOnRectangle,
            str_starts_with($activity->event, 'security.password') => Heroicon::OutlinedLockClosed,
            str_starts_with($activity->event, 'security.sms') => Heroicon::OutlinedChatBubbleOvalLeft,
            $activity->category === 'api_keys' => Heroicon::OutlinedKey,
            $activity->category === 'webhooks' => Heroicon::OutlinedBolt,
            $activity->category === 'security' => Heroicon::OutlinedShieldCheck,
            default => Heroicon::OutlinedClock,
        };
    }

    public function identityConfirmedAgo(): ?string
    {
        if (! Account::identityConfirmed()) {
            return null;
        }

        return now()->setTimestamp((int) session('auth.password_confirmed_at'))->diffForHumans();
    }

    public function identityHours(): int
    {
        return max(1, intdiv((int) Account::option('security.password_confirmation_minutes', 120), 60));
    }

    public function smsPhoneMasked(): ?string
    {
        return $this->smsProvider()?->phone($this->user())?->masked();
    }

    public function smsChannelsText(): string
    {
        return Str::of(collect(['sms', 'whatsapp'])->filter(fn (string $channel): bool => Account::canSend($channel))->map(fn (string $channel): string => __('filament-account::profile.contacts.channels.'.$channel))->join(' / '))->toString();
    }
}
