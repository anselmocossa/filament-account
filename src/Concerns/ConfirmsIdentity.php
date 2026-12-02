<?php

namespace Filament\Account\Concerns;

use Filament\Account\Account;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Facades\Filament;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * "Confirm it is you", like GitHub's sudo mode: the actions a page lists in
 * $identityActions open the password prompt first when the person has not
 * typed it within the window (2 hours by default), then the action itself.
 */
trait ConfirmsIdentity
{
    /**
     * Names of this page's actions that need a recent password.
     *
     * @return array<int, string>
     */
    protected function identityActions(): array
    {
        return [];
    }

    public function mountAction(string $name, array $arguments = [], array $context = []): mixed
    {
        if (
            $this->mountedActions === [] &&
            in_array($name, $this->identityActions(), true) &&
            ! Account::identityConfirmed()
        ) {
            return parent::mountAction('confirmIdentity', ['then' => $name, 'arguments' => $arguments], $context);
        }

        return parent::mountAction($name, $arguments, $context);
    }

    public function confirmIdentityAction(): Action
    {
        $minutes = (int) Account::option('security.password_confirmation_minutes', 120);
        $app = $this->identityAppProvider();

        return Action::make('confirmIdentity')
            ->modalIcon(Heroicon::OutlinedLockClosed)
            ->modalHeading(__('filament-account::account.identity.heading'))
            ->modalDescription(__('filament-account::account.identity.description', ['hours' => max(1, intdiv($minutes, 60))]))
            ->modalWidth(Width::Medium)
            ->modalSubmitActionLabel(__('filament-account::account.identity.submit'))
            ->schema([
                TextInput::make('password')
                    ->label(__('filament-account::account.identity.password'))
                    ->password()
                    ->revealable()
                    ->autocomplete('current-password')
                    ->required(fn (Get $get): bool => ! $get('use_app'))
                    ->hidden(fn (Get $get): bool => (bool) $get('use_app'))
                    ->hintActions($this->forgotPasswordUrl() === null ? [] : [
                        Action::make('forgot')
                            ->label(__('filament-account::account.identity.forgot'))
                            ->url($this->forgotPasswordUrl()),
                    ]),
                OneTimeCodeInput::make('code')
                    ->label(__('filament-account::account.identity.code'))
                    ->required(fn (Get $get): bool => (bool) $get('use_app'))
                    ->visible(fn (Get $get): bool => (bool) $get('use_app')),
                Toggle::make('use_app')
                    ->label(__('filament-account::account.identity.use_app'))
                    ->live()
                    ->visible($app !== null),
            ])
            ->action(function (array $data, array $arguments) use ($app): void {
                $user = $this->user();

                $valid = filled($data['use_app'] ?? null) && $app !== null && $user instanceof HasAppAuthentication
                    ? $app->verifyCode((string) $data['code'], $user->getAppAuthenticationSecret(), shouldPreventCodeReuse: true)
                    : Hash::check((string) ($data['password'] ?? ''), (string) $user->getAuthPassword());

                if (! $valid) {
                    throw ValidationException::withMessages([
                        'mountedActions.0.data.'.(filled($data['use_app'] ?? null) ? 'code' : 'password') => __(filled($data['use_app'] ?? null) ? 'filament-account::account.identity.wrong_code' : 'filament-account::account.identity.wrong'),
                    ]);
                }

                Account::confirmIdentity();

                if (filled($arguments['then'] ?? null)) {
                    $this->replaceMountedAction($arguments['then'], $arguments['arguments'] ?? []);
                }
            });
    }

    protected function identityAppProvider(): ?AppAuthentication
    {
        $user = Account::user();

        foreach (Filament::getCurrentOrDefaultPanel()?->getMultiFactorAuthenticationProviders() ?? [] as $provider) {
            if ($provider instanceof AppAuthentication && $user !== null && $provider->isEnabled($user)) {
                return $provider;
            }
        }

        return null;
    }

    protected function forgotPasswordUrl(): ?string
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        return $panel?->hasPasswordReset() ? $panel->getRequestPasswordResetUrl() : null;
    }
}
