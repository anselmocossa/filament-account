<?php

namespace Filament\Account\Security;

use Filament\Account\Account;
use Filament\Account\Models\Contact;
use Filament\Account\Models\Device;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The five recommendations of "Security check-up", the "3 of 5" of the
 * user menu and of the profile's "Account protection".
 */
class SecurityCheckup
{
    /**
     * @return Collection<int, SecurityCheck>
     */
    public static function for(Model $user): Collection
    {
        $settings = Account::settings($user);
        $app = static::appProvider();
        $appEnabled = $app !== null && $app->isEnabled($user);
        $codesLeft = count($settings->app_authentication_recovery_codes ?? []);
        $codesTotal = $app?->getRecoveryCodeCount() ?? 8;
        $idleDays = (int) Account::option('security.session_idle_days', 30);

        $idle = $idleDays <= 0 ? null : Device::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->active()
            ->where('last_active_at', '<', now()->subDays($idleDays))
            ->latest('last_active_at')
            ->first();

        $hasRecoveryContact = Contact::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->verified()
            ->get()
            ->contains(fn (Contact $contact): bool => $contact->servesFor('recovery') || $contact->type === Contact::PHONE);

        $passwordAge = $settings->password_changed_at;

        return collect([
            new SecurityCheck(
                key: 'app',
                done: $appEnabled,
                visible: $app !== null,
                parameters: [],
            ),
            new SecurityCheck(
                key: 'sessions',
                done: $idle === null,
                visible: true,
                parameters: $idle === null ? ['days' => $idleDays] : [
                    'device' => $idle->agent()->label(),
                    'location' => $idle->location ?? $idle->ip_address ?? '',
                    'days' => (int) $idle->last_active_at?->diffInDays(now(), absolute: true),
                ],
            ),
            new SecurityCheck(
                key: 'password',
                done: $passwordAge === null || $passwordAge->gt(now()->subYear()),
                visible: true,
                parameters: $passwordAge === null ? ['variant' => 'unknown'] : ['ago' => $passwordAge->diffForHumans()],
            ),
            new SecurityCheck(
                key: 'recovery_contact',
                done: $hasRecoveryContact,
                visible: (bool) Account::option('profile.contacts.emails', true) || (bool) Account::option('profile.contacts.phones', true),
                parameters: [],
            ),
            new SecurityCheck(
                key: 'recovery_codes',
                done: $appEnabled && $codesLeft > 0,
                visible: $app !== null && $app->isRecoverable(),
                parameters: ['left' => $codesLeft, 'total' => $codesTotal, ...($appEnabled ? [] : ['variant' => 'no_app'])],
            ),
        ])->filter(fn (SecurityCheck $check): bool => $check->visible)->values();
    }

    /**
     * @return array{done: int, total: int}
     */
    public static function score(Model $user): array
    {
        $checks = static::for($user);

        return ['done' => $checks->where('done', true)->count(), 'total' => $checks->count()];
    }

    public static function appProvider(): ?AppAuthentication
    {
        foreach (Filament::getCurrentOrDefaultPanel()?->getMultiFactorAuthenticationProviders() ?? [] as $provider) {
            if ($provider instanceof AppAuthentication) {
                return $provider;
            }
        }

        return null;
    }
}
