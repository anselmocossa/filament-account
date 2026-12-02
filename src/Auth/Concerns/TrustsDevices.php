<?php

namespace Filament\Account\Auth\Concerns;

use Filament\Account\Account;
use Filament\Account\Auth\TrustedDevices;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * For a Login page (Filament\Auth\Pages\Login or a subclass): skips the
 * second step on a device the person trusted, and offers to trust this one.
 */
trait TrustsDevices
{
    public bool $trustThisDevice = false;

    public function authenticate(): ?LoginResponse
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $user = $this->accountUserFromCredentials();
        $trusted = TrustedDevices::current($user);

        if ($trusted !== null) {
            $response = TrustedDevices::withoutChallenge($panel, fn (): ?LoginResponse => parent::authenticate());

            if ($response !== null) {
                $trusted->forceFill(['last_used_at' => now()])->save();
            }

            return $response;
        }

        $challenged = filled($this->userUndertakingMultiFactorAuthentication);
        $response = parent::authenticate();
        $signedIn = Account::user();

        if ($response !== null && $challenged && $this->trustThisDevice && TrustedDevices::allowedFor($signedIn)) {
            TrustedDevices::trust($signedIn);
        }

        return $response;
    }

    protected function accountUserFromCredentials(): ?Model
    {
        try {
            $credentials = $this->getCredentialsFromFormData($this->data ?? []);
            unset($credentials['password']);

            $user = $credentials === [] ? null : Filament::auth()->getProvider()->retrieveByCredentials($credentials); /** @phpstan-ignore-line */
        } catch (Throwable) {
            return null;
        }

        return $user instanceof Model ? $user : null;
    }

    public function trustDeviceForm(Schema $schema): Schema
    {
        return $schema->components([
            Checkbox::make('trustThisDevice')
                ->label(fn (): string => __('filament-account::security.trusted.checkbox', ['days' => TrustedDevices::days()]))
                ->visible(fn (): bool => TrustedDevices::allowedFor($this->accountUserFromCredentials())),
        ]);
    }

    public function getMultiFactorChallengeFormContentComponent(): Component
    {
        return Form::make([
            EmbeddedSchema::make('multiFactorChallengeForm'),
            EmbeddedSchema::make('trustDeviceForm'),
        ])
            ->id('multiFactorChallengeForm')
            ->livewireSubmitHandler('authenticate')
            ->footer([
                Actions::make($this->getMultiFactorChallengeFormActions())
                    ->alignment($this->getMultiFactorChallengeFormActionsAlignment())
                    ->fullWidth($this->hasFullWidthMultiFactorChallengeFormActions()),
            ])
            ->visible(fn (): bool => filled($this->userUndertakingMultiFactorAuthentication));
    }
}
