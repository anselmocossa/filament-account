<?php

namespace Filament\Account\Support;

use Filament\Account\Account;
use Filament\Account\Models\Contact;
use Filament\Account\Notifications\ContactVerificationCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use SensitiveParameter;

/**
 * The 6-digit code that proves a new e-mail or phone belongs to the person.
 */
class ContactVerification
{
    public const MAX_ATTEMPTS = 5;

    /**
     * @return array<int, string> sms and/or whatsapp, the ones with a sender
     */
    public static function phoneChannels(): array
    {
        return array_values(array_filter(['sms', 'whatsapp'], fn (string $channel): bool => Account::canSend($channel)));
    }

    public static function send(Contact $contact, ?string $channel = null): bool
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $channel = $contact->type === Contact::EMAIL ? 'mail' : ($channel ?? $contact->code_channel ?? static::phoneChannels()[0] ?? null);

        if ($channel === null) {
            return false;
        }

        $minutes = (int) Account::option('profile.contacts.code_minutes', 10);

        $contact->forceFill([
            'code' => Hash::make($code),
            'code_channel' => $channel,
            'code_sent_at' => now(),
            'code_expires_at' => now()->addMinutes($minutes),
            'attempts' => 0,
        ])->save();

        if ($channel === 'mail') {
            Notification::route('mail', $contact->value)->notify(new ContactVerificationCode($code, $minutes));

            return true;
        }

        return Account::send($channel, $contact->value, __('filament-account::profile.contacts.code_message', [
            'code' => $code,
            'brand' => Account::brand(),
            'minutes' => $minutes,
        ]));
    }

    /**
     * Seconds before another code may be sent.
     */
    public static function waitSeconds(Contact $contact): int
    {
        if ($contact->code_sent_at === null) {
            return 0;
        }

        $wait = (int) Account::option('profile.contacts.resend_seconds', 60);

        return max(0, $wait - (int) $contact->code_sent_at->diffInSeconds(now(), absolute: true));
    }

    public static function verify(Contact $contact, #[SensitiveParameter] string $code): bool
    {
        if ($contact->code === null || $contact->code_expires_at?->isPast() || $contact->attempts >= static::MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check(preg_replace('/\D/', '', $code) ?? '', $contact->code)) {
            $contact->increment('attempts');

            return false;
        }

        $contact->forceFill([
            'verified_at' => now(),
            'code' => null,
            'code_expires_at' => null,
            'attempts' => 0,
        ])->save();

        return true;
    }

    /**
     * "+258 86 455 1209" from the country code and what the person typed.
     */
    public static function normalisePhone(string $number, ?string $countryCode = null): string
    {
        $number = trim($number);
        $digits = preg_replace('/\D/', '', $number) ?? '';

        if (str_starts_with($number, '+') || $countryCode === null) {
            return '+'.ltrim($digits, '0');
        }

        $country = preg_replace('/\D/', '', $countryCode) ?? '';

        if (str_starts_with($digits, $country) && strlen($digits) > 9) {
            return '+'.$digits;
        }

        return '+'.$country.ltrim($digits, '0');
    }
}
