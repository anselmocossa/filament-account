<?php

namespace Filament\Account\Http\Controllers;

use Filament\Account\Account;
use Filament\Account\Models\ConnectedAccount;
use Filament\Account\Pages\Profile;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * One callback for both uses of a connected account: a signed-in person
 * connects it, a guest signs in with it.
 */
class ConnectedAccountController
{
    public function redirect(string $provider): SymfonyRedirect
    {
        $this->ensureProvider($provider);

        return Socialite::driver($provider)->redirectUrl($this->callbackUrl($provider))->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        $this->ensureProvider($provider);
        $name = __('filament-account::profile.connected.providers.'.$provider);
        $name = str_starts_with($name, 'filament-account::') ? Str::headline($provider) : $name;

        try {
            $social = Socialite::driver($provider)->redirectUrl($this->callbackUrl($provider))->user();
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->danger()->title(__('filament-account::profile.connected.failed', ['provider' => $name]))->send();

            return redirect()->to(Account::user() ? Profile::getUrl() : Filament::getLoginUrl());
        }

        $existing = ConnectedAccount::query()->where('provider', $provider)->where('provider_id', (string) $social->getId())->first();
        $user = Account::user();

        if ($user !== null) {
            if ($existing !== null && ($existing->user_type !== $user->getMorphClass() || (string) $existing->user_id !== (string) $user->getKey())) {
                Notification::make()->danger()->title(__('filament-account::profile.connected.taken', ['provider' => $name]))->send();

                return redirect()->to(Profile::getUrl());
            }

            ConnectedAccount::query()->updateOrCreate(
                ['provider' => $provider, 'provider_id' => (string) $social->getId()],
                ['user_type' => $user->getMorphClass(), 'user_id' => $user->getKey(), 'email' => $social->getEmail(), 'name' => $social->getName()],
            );

            Account::log($user, 'profile.account_connected', ['provider' => $name]);
            Notification::make()->success()->title(__('filament-account::profile.connected.connected', ['provider' => $name]))->send();

            return redirect()->to(Profile::getUrl());
        }

        $owner = $existing?->user;

        if (! $owner instanceof Model) {
            Notification::make()->warning()->title(__('filament-account::profile.connected.not_found', ['provider' => $name]))->send();

            return redirect()->to(Filament::getLoginUrl());
        }

        // A connected account replaces the password, never the second step.
        foreach (Filament::getMultiFactorAuthenticationProviders() as $multiFactor) {
            if ($multiFactor->isEnabled($owner)) {
                Notification::make()->warning()->title(__('filament-account::profile.connected.needs_second_step'))->send();

                return redirect()->to(Filament::getLoginUrl());
            }
        }

        Filament::auth()->login($owner);
        session()->regenerate();

        return redirect()->intended(Filament::getUrl());
    }

    protected function ensureProvider(string $provider): void
    {
        abort_unless(in_array($provider, (array) Account::option('profile.connected_accounts', []), true), 404);
    }

    protected function callbackUrl(string $provider): string
    {
        return route('filament.'.Filament::getCurrentOrDefaultPanel()->getId().'.account.oauth.callback', ['provider' => $provider]);
    }
}
