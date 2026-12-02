<?php

namespace Filament\Account\Concerns;

use Filament\Account\Account;
use Filament\Account\Models\AccountSettings;
use Filament\Account\Models\Activity;
use Filament\Account\Models\ApiKey;
use Filament\Account\Models\Contact;
use Filament\Account\Models\Device;
use Filament\Account\Models\Webhook;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\Storage;
use SensitiveParameter;

/**
 * For the user model (with the HasAccount interface).
 */
trait InteractsWithAccount
{
    public function accountSettings(): MorphOne
    {
        return $this->morphOne(AccountSettings::class, 'user');
    }

    public function accountContacts(): MorphMany
    {
        return $this->morphMany(Contact::class, 'user');
    }

    public function accountDevices(): MorphMany
    {
        return $this->morphMany(Device::class, 'user');
    }

    public function accountActivities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'user');
    }

    public function accountApiKeys(): MorphMany
    {
        return $this->morphMany(ApiKey::class, 'user');
    }

    public function accountWebhooks(): MorphMany
    {
        return $this->morphMany(Webhook::class, 'user');
    }

    public function account(): AccountSettings
    {
        return Account::settings($this);
    }

    // Filament: authenticator app ---------------------------------------------

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->account()->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        $this->account()->forceFill(['app_authentication_secret' => $secret])->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return (string) ($this->email ?? $this->name ?? $this->getKey());
    }

    /**
     * @return array<string>|null
     */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->account()->app_authentication_recovery_codes;
    }

    /**
     * @param  array<string>|null  $codes
     */
    public function saveAppAuthenticationRecoveryCodes(#[SensitiveParameter] ?array $codes): void
    {
        $this->account()->forceFill(['app_authentication_recovery_codes' => $codes])->save();
    }

    // Filament: code by e-mail -----------------------------------------------------

    public function hasEmailAuthentication(): bool
    {
        return (bool) $this->account()->has_email_authentication;
    }

    public function toggleEmailAuthentication(bool $condition): void
    {
        $this->account()->forceFill(['has_email_authentication' => $condition])->save();
    }

    // Avatar -------------------------------------------------------------------

    public function getFilamentAvatarUrl(): ?string
    {
        $path = $this->account()->read('profile', 'avatar');

        if (blank($path)) {
            return null;
        }

        return Storage::disk((string) Account::option('profile.avatar.disk', 'public'))->url($path);
    }
}
