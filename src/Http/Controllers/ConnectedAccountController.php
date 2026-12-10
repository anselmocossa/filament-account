<?php

namespace Filament\Account\Http\Controllers;

use Filament\Account\Account;
use Filament\Account\Models\ConnectedAccount;
use Filament\Account\Pages\Profile;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Notifications\Notification;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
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

        return $this->signInGuest($provider, $name, (string) $social->getId(), $social->getEmail());
    }

    /**
     * A guest's sign-in with a provider: the connected account, or the e-mail
     * with providerSignIn(), finds the person. It never creates an account.
     */
    public function signInGuest(string $provider, string $name, string $providerId, ?string $email): RedirectResponse
    {
        $existing = ConnectedAccount::query()->where('provider', $provider)->where('provider_id', $providerId)->first();
        $owner = $existing?->user;
        $byEmail = (bool) Account::option('login.providers.by_email', false);

        // providerSignIn(): the e-mail the provider gives finds the account,
        // without connecting it first. It never creates one.
        if (! $owner instanceof Model && $byEmail) {
            $owner = $this->userByEmail($email);
        }

        if (! $owner instanceof Model) {
            $message = $byEmail
                ? __('filament-account::login.no_account')
                : __('filament-account::profile.connected.not_found', ['provider' => $name]);

            Notification::make()->warning()->title($message)->send();

            return redirect()->to(Filament::getLoginUrl());
        }

        if ($owner instanceof FilamentUser && ! $owner->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            Notification::make()->warning()->title(__('filament-account::login.no_account'))->send();

            return redirect()->to(Filament::getLoginUrl());
        }

        // A connected account replaces the password. The second step stays,
        // unless providerSignIn() leaves it to the provider (Google, Microsoft 365).
        if (! Account::option('login.providers.skip_two_factor', false)) {
            foreach (Filament::getMultiFactorAuthenticationProviders() as $multiFactor) {
                if ($multiFactor->isEnabled($owner)) {
                    Notification::make()->warning()->title(__('filament-account::profile.connected.needs_second_step'))->send();

                    return redirect()->to(Filament::getLoginUrl());
                }
            }
        }

        Filament::auth()->login($owner);
        session()->regenerate();

        return redirect()->intended(Filament::getUrl());
    }

    /**
     * The account with this e-mail, in any case.
     */
    protected function userByEmail(?string $email): ?Model
    {
        $email = mb_strtolower(trim((string) $email));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        $provider = Filament::auth()->getProvider(); // @phpstan-ignore-line

        $user = $provider instanceof EloquentUserProvider
            ? $provider->createModel()->newQuery()->whereRaw('lower(email) = ?', [$email])->first()
            : $provider->retrieveByCredentials(['email' => $email]);

        return $user instanceof Model && $user instanceof Authenticatable ? $user : null;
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
