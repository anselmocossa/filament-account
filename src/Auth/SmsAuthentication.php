<?php

namespace Filament\Account\Auth;

use Closure;
use Filament\Account\Account;
use Filament\Account\Models\Contact;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\Contracts\HasBeforeChallengeHook;
use Filament\Auth\MultiFactor\Contracts\MultiFactorAuthenticationProvider;
use Filament\Facades\Filament;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use SensitiveParameter;

/**
 * The second step by SMS or WhatsApp, to the person's main verified phone.
 * Turned on with AccountPlugin::make()->smsAuthentication() and a sender.
 */
class SmsAuthentication implements HasBeforeChallengeHook, MultiFactorAuthenticationProvider
{
    public const ID = 'sms_code';

    protected int $codeExpiryMinutes = 5;

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return static::ID;
    }

    public function getLoginFormLabel(): string
    {
        return __('filament-account::security.sms.login_label');
    }

    public function isEnabled(Authenticatable $user): bool
    {
        if (! $user instanceof Model) {
            return false;
        }

        return (bool) Account::settings($user)->has_sms_authentication && $this->phone($user) !== null;
    }

    public function enable(Model $user): void
    {
        Account::settings($user)->forceFill(['has_sms_authentication' => true])->save();
    }

    public function disable(Model $user): void
    {
        Account::settings($user)->forceFill(['has_sms_authentication' => false])->save();
    }

    public function phone(Model $user): ?Contact
    {
        return Account::primaryPhone($user);
    }

    /**
     * SMS when there is an SMS sender, otherwise WhatsApp; the channel the
     * phone was verified with wins when both exist.
     */
    public function channel(Model $user): ?string
    {
        $phone = $this->phone($user);
        $preferred = $phone?->code_channel;

        if ($preferred !== null && Account::canSend($preferred)) {
            return $preferred;
        }

        foreach (['sms', 'whatsapp'] as $channel) {
            if (Account::canSend($channel)) {
                return $channel;
            }
        }

        return null;
    }

    public function codeExpiryMinutes(int $minutes): static
    {
        $this->codeExpiryMinutes = $minutes;

        return $this;
    }

    public function getCodeExpiryMinutes(): int
    {
        return $this->codeExpiryMinutes;
    }

    public function sendCode(Model $user, ?string $channel = null): bool
    {
        $phone = $this->phone($user);
        $channel ??= $this->channel($user);

        if ($phone === null || $channel === null || ! Account::canSend($channel)) {
            return false;
        }

        $limiter = 'filament-account:sms:'.$user->getMorphClass().':'.$user->getKey();

        if (RateLimiter::tooManyAttempts($limiter, maxAttempts: 3)) {
            return false;
        }

        RateLimiter::hit($limiter, 600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes($this->codeExpiryMinutes);

        Cache::put($this->cacheKey($user), ['hash' => Hash::make($code), 'expires_at' => $expiresAt->getTimestamp()], $expiresAt);

        return Account::send($channel, $phone->value, __('filament-account::security.sms.message', [
            'code' => $code,
            'brand' => Account::brand(),
            'minutes' => $this->codeExpiryMinutes,
        ]));
    }

    public function verifyCode(#[SensitiveParameter] string $code, ?Model $user = null): bool
    {
        $user ??= Account::user();

        if ($user === null) {
            return false;
        }

        $stored = Cache::get($this->cacheKey($user));

        if (! is_array($stored) || ($stored['expires_at'] ?? 0) < now()->getTimestamp()) {
            return false;
        }

        if (! Hash::check($code, (string) ($stored['hash'] ?? ''))) {
            return false;
        }

        Cache::forget($this->cacheKey($user));

        return true;
    }

    protected function cacheKey(Model $user): string
    {
        $session = app()->bound('session') ? session()->getId() : '';

        return 'filament-account:sms-code:'.hash('sha256', $user->getMorphClass().'|'.$user->getKey().'|'.$session);
    }

    public function beforeChallenge(Authenticatable $user): void
    {
        if ($user instanceof Model) {
            $this->sendCode($user);
        }
    }

    /**
     * The Security page draws its own rows; nothing for Filament's profile.
     */
    public function getManagementSchemaComponents(): array
    {
        return [];
    }

    public function getChallengeFormComponents(Authenticatable $user): array
    {
        $phone = $user instanceof Model ? $this->phone($user) : null;

        $input = OneTimeCodeInput::make('code');

        // submitOnCompletion() arrived in a later Filament 5 release.
        if (method_exists($input, 'submitOnCompletion')) {
            $input->submitOnCompletion();
        }

        return [
            $input
                ->label(__('filament-account::security.sms.code_label'))
                ->helperText($phone ? __('filament-account::security.sms.sent_to', ['phone' => $phone->masked()]) : null)
                ->validationAttribute('code')
                ->belowContent(Action::make('resendSmsCode')
                    ->label(__('filament-account::security.sms.resend'))
                    ->link()
                    ->action(function () use ($user): void {
                        $sent = $user instanceof Model && $this->sendCode($user);

                        Notification::make()
                            ->title(__($sent ? 'filament-account::security.sms.resent' : 'filament-account::security.sms.throttled'))
                            ->{$sent ? 'success' : 'danger'}()
                            ->send();
                    }))
                ->required()
                ->rule(fn (): Closure => function (string $attribute, #[SensitiveParameter] $value, Closure $fail) use ($user): void {
                    if (is_string($value) && $user instanceof Model && $this->verifyCode($value, $user)) {
                        return;
                    }

                    $fail(__('filament-account::security.sms.invalid'));
                }),
        ];
    }

    public static function isRegistered(): bool
    {
        return array_key_exists(static::ID, Filament::getCurrentOrDefaultPanel()?->getMultiFactorAuthenticationProviders() ?? []);
    }
}
