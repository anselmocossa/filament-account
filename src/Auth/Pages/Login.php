<?php

namespace Filament\Account\Auth\Pages;

use Filament\Account\Account;
use Filament\Account\Auth\Concerns\TrustsDevices;
use Filament\Account\Auth\LoginCodes;
use Filament\Account\Auth\TrustedDevices;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\MultiFactor\Contracts\HasBeforeChallengeHook;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Forms\Components\TextInput;
use Filament\Models\Contracts\FilamentUser;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Locked;
use RuntimeException;

/**
 * Filament's login with trusted devices and, when the plugin turns them on:
 *
 * - the e-mail first: the password shows after "Sign in" (emailFirstLogin());
 * - "Sign in with a code": six digits by e-mail instead of the password (loginWithCode()).
 *
 * The code replaces the password, never the second step: a person with two-step
 * verification answers the same challenge as after the password, unless this
 * device is trusted.
 */
class Login extends BaseLogin
{
    use TrustsDevices {
        TrustsDevices::authenticate as protected authenticateWithPassword;
    }

    /**
     * "Sign in" was pressed with the e-mail, so the password shows.
     */
    public bool $passwordRequested = false;

    /**
     * A code went to the e-mail, so the code field shows.
     */
    public bool $codeRequested = false;

    /**
     * The account whose code was confirmed and that now answers the second
     * step. Locked and encrypted, like userUndertakingMultiFactorAuthentication:
     * the browser can neither change it nor forge it.
     */
    #[Locked]
    public ?string $codeConfirmedFor = null;

    public static function emailFirst(): bool
    {
        return (bool) Account::option('login.email_first', false);
    }

    // Form -----------------------------------------------------------------------

    public function form(Schema $schema): Schema
    {
        return $schema->components(array_values(array_filter([
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            LoginCodes::enabled() ? $this->getCodeFormComponent() : null,
            $this->getRememberFormComponent(),
        ])));
    }

    protected function getEmailFormComponent(): Component
    {
        $component = parent::getEmailFormComponent();

        // The buttons under the form follow the e-mail as it is typed.
        if ($this->changesLogin() && $component instanceof TextInput) {
            $component->live(debounce: 400);
        }

        return $component;
    }

    protected function getPasswordFormComponent(): Component
    {
        $component = parent::getPasswordFormComponent();

        if ($this->changesLogin() && $component instanceof Field) {
            $component
                ->required(fn (Get $get): bool => $this->passwordVisible($get('email')))
                ->visible(fn (Get $get): bool => $this->passwordVisible($get('email')));
        }

        return $component;
    }

    protected function getRememberFormComponent(): Component
    {
        $component = parent::getRememberFormComponent();

        if ($this->changesLogin() && $component instanceof Field) {
            $component->visible(fn (Get $get): bool => $this->passwordVisible($get('email')));
        }

        return $component;
    }

    protected function getCodeFormComponent(): Component
    {
        $resend = Blade::render(
            '<x-filament::link tag="button" type="button" wire:click="requestCode" tabindex="-1">{{ $label }}</x-filament::link>',
            ['label' => __('filament-account::login.code.resend')],
        );

        return OneTimeCodeInput::make('code')
            ->label(__('filament-account::login.code.label'))
            ->length(6)
            ->hint(new HtmlString($resend))
            ->helperText(__('filament-account::login.code.helper', ['minutes' => LoginCodes::minutes()]))
            ->dehydrated(false)
            ->visible(fn (): bool => $this->codeRequested && static::isEmail($this->emailFromForm()));
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        if (! LoginCodes::enabled()) {
            return parent::getFormActions();
        }

        return [
            $this->getAuthenticateFormAction()
                ->visible(fn (): bool => ! $this->codeRequested),
            Action::make('confirmCode')
                ->label(__('filament-account::login.actions.confirm_code'))
                ->visible(fn (): bool => $this->codeRequested && static::isEmail($this->emailFromForm()))
                ->action(fn () => $this->signInWithCode()),
            Action::make('requestCode')
                ->label(__('filament-account::login.actions.sign_in_with_code'))
                ->color('gray')
                ->outlined()
                ->visible(fn (): bool => ! $this->codeRequested && static::isEmail($this->emailFromForm()))
                ->action(fn () => $this->requestCode()),
            Action::make('usePassword')
                ->label(__('filament-account::login.actions.use_password'))
                ->color('gray')
                ->outlined()
                ->visible(fn (): bool => $this->codeRequested && static::isEmail($this->emailFromForm()))
                ->action(fn () => $this->usePassword()),
        ];
    }

    // Sign in ----------------------------------------------------------------------

    public function authenticate(): ?LoginResponse
    {
        if (filled($this->codeConfirmedFor)) {
            return $this->completeCodeChallenge();
        }

        // Enter in the code field confirms the code.
        if ($this->codeRequested && LoginCodes::enabled()) {
            $this->signInWithCode();

            return null;
        }

        if (static::emailFirst() && ! $this->passwordRequested) {
            if (! static::isEmail($this->emailFromForm())) {
                Notification::make()->title(__('filament-account::login.email_first'))->warning()->send();

                return null;
            }

            $this->passwordRequested = true;

            return null;
        }

        return $this->authenticateWithPassword();
    }

    /**
     * Sends a code when the account may sign in here. The answer is the same
     * either way, so the page does not tell who has an account.
     */
    public function requestCode(): void
    {
        if (! LoginCodes::enabled()) {
            return;
        }

        $email = $this->emailFromForm();

        if (! static::isEmail($email)) {
            Notification::make()->title(__('filament-account::login.email_first'))->warning()->send();

            return;
        }

        if ($this->userWhoMaySignIn($email) !== null) {
            try {
                LoginCodes::send($email, request()->ip(), request()->userAgent());
            } catch (RuntimeException $exception) {
                Notification::make()->title($exception->getMessage())->warning()->send();

                return;
            }
        }

        $this->codeRequested = true;

        Notification::make()->title(__('filament-account::login.code.sent'))->success()->send();
    }

    public function signInWithCode(): void
    {
        if (! LoginCodes::enabled()) {
            return;
        }

        $email = $this->emailFromForm();

        try {
            LoginCodes::confirm($email, (string) data_get($this->form->getRawState(), 'code', ''));
        } catch (RuntimeException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        $user = $this->userWhoMaySignIn($email);

        if ($user === null) {
            Notification::make()->title(__('filament-account::login.no_account'))->danger()->send();

            return;
        }

        $trusted = TrustedDevices::current($user);

        if ($trusted === null && $this->startCodeChallenge($user)) {
            return;
        }

        $trusted?->forceFill(['last_used_at' => now()])->save();

        $this->signIn($user);
    }

    public function usePassword(): void
    {
        $this->codeRequested = false;
        $this->passwordRequested = true;
    }

    // Second step after the code ---------------------------------------------------

    /**
     * Opens the panel's two-step challenge for a person who confirmed the code,
     * as the login does after the password. False when the person has none.
     */
    protected function startCodeChallenge(Model $user): bool
    {
        // Filament 5.10 and later keep the person under challenge as an array.
        if (method_exists($this, 'getMultiFactorChallenge')) {
            $challenge = $this->getMultiFactorChallenge();
            $provider = $challenge->getFirstEnabledProvider($user);

            if ($provider === null) {
                return false;
            }

            $data = [
                'identifier' => $user->getAuthIdentifier(),
                'userKey' => Filament::getUserScopedAuthIdentifier($user),
            ];

            if (method_exists($this, 'getUserUndertakingMultiFactorAuthenticationPasswordKey')) {
                $data['passwordKey'] = $this->getUserUndertakingMultiFactorAuthenticationPasswordKey($user);
            }

            $this->userUndertakingMultiFactorAuthentication = encrypt($data);
            $this->codeConfirmedFor = encrypt($user->getAuthIdentifier());

            $challenge->beforeChallenge($user, $provider);
            $this->cacheSchema('multiFactorChallengeForm', null);
            $this->multiFactorChallengeForm->fill();

            return true;
        }

        foreach (Filament::getMultiFactorAuthenticationProviders() as $provider) {
            if (! $provider->isEnabled($user)) {
                continue;
            }

            $this->userUndertakingMultiFactorAuthentication = encrypt($user->getAuthIdentifier());
            $this->codeConfirmedFor = encrypt($user->getAuthIdentifier());

            if ($provider instanceof HasBeforeChallengeHook) {
                $provider->beforeChallenge($user);
            }

            $this->multiFactorChallengeForm->fill();

            return true;
        }

        return false;
    }

    protected function completeCodeChallenge(): ?LoginResponse
    {
        try {
            $confirmed = decrypt((string) $this->codeConfirmedFor);
            $user = $this->userUnderChallenge();
        } catch (DecryptException) {
            return $this->startOver();
        }

        if ($user === null || (string) $user->getAuthIdentifier() !== (string) $confirmed || ! $this->mayAccessPanel($user)) {
            return $this->startOver();
        }

        if ($this->isMultiFactorChallengeRateLimited($user)) {
            return null;
        }

        if (method_exists($this, 'cacheSchema')) {
            $this->cacheSchema('multiFactorChallengeForm', null);
        }

        $this->multiFactorChallengeForm->validate();

        $trust = $this->trustThisDevice && TrustedDevices::allowedFor($user);

        $this->signIn($user);

        if ($trust) {
            TrustedDevices::trust($user);
        }

        return null;
    }

    protected function userUnderChallenge(): ?Model
    {
        if (method_exists($this, 'getUserUndertakingMultiFactorAuthentication')) {
            $user = $this->getUserUndertakingMultiFactorAuthentication();
        } else {
            $user = Filament::auth()->getProvider()->retrieveById(decrypt((string) $this->userUndertakingMultiFactorAuthentication)); // @phpstan-ignore-line
        }

        return $user instanceof Model ? $user : null;
    }

    protected function startOver(): ?LoginResponse
    {
        $this->codeConfirmedFor = null;
        $this->userUndertakingMultiFactorAuthentication = null;
        $this->codeRequested = false;

        Notification::make()->title(__('filament-account::login.no_account'))->danger()->send();

        return null;
    }

    /**
     * Signs the person in and goes where the panel's LoginResponse sends them.
     */
    protected function signIn(Model $user): void
    {
        if (! $user instanceof Authenticatable) {
            return;
        }

        Filament::auth()->login($user);
        session()->regenerate();

        $this->codeConfirmedFor = null;
        $this->userUndertakingMultiFactorAuthentication = null;

        $response = app(LoginResponse::class)->toResponse(request());

        $this->redirect($response instanceof RedirectResponse ? $response->getTargetUrl() : Filament::getUrl());
    }

    // Helpers ----------------------------------------------------------------------

    /**
     * The account with this e-mail (in any case) that may open this panel.
     */
    protected function userWhoMaySignIn(string $email): ?Model
    {
        $email = mb_strtolower(trim($email));

        if (! static::isEmail($email)) {
            return null;
        }

        $provider = Filament::auth()->getProvider(); // @phpstan-ignore-line

        $user = $provider instanceof EloquentUserProvider
            ? $provider->createModel()->newQuery()->whereRaw('lower(email) = ?', [$email])->first()
            : $provider->retrieveByCredentials(['email' => $email]);

        return $user instanceof Model && $user instanceof Authenticatable && $this->mayAccessPanel($user) ? $user : null;
    }

    protected function mayAccessPanel(Model $user): bool
    {
        return ! $user instanceof FilamentUser || $user->canAccessPanel(Filament::getCurrentOrDefaultPanel());
    }

    /**
     * The login differs from Filament's only when one of its options is on.
     */
    protected function changesLogin(): bool
    {
        return static::emailFirst() || LoginCodes::enabled();
    }

    protected function passwordVisible(mixed $email): bool
    {
        if ($this->codeRequested) {
            return false;
        }

        return ! static::emailFirst() || ($this->passwordRequested && static::isEmail($email));
    }

    protected function emailFromForm(): string
    {
        $email = data_get($this->form->getRawState(), 'email');

        return is_string($email) ? trim($email) : '';
    }

    protected static function isEmail(mixed $email): bool
    {
        return is_string($email) && filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }
}
