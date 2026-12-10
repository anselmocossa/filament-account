<?php

use Filament\Account\Account;
use Filament\Account\Auth\LoginCodes;
use Filament\Account\Auth\Pages\Login;
use Filament\Account\Auth\SmsAuthentication;
use Filament\Account\Auth\TrustedDevices;
use Filament\Account\Http\Controllers\ConnectedAccountController;
use Filament\Account\Models\ConnectedAccount;
use Filament\Account\Models\Contact;
use Filament\Account\Models\LoginCode;
use Filament\Account\Models\TrustedDevice;
use Filament\Account\Notifications\LoginCodeNotification;
use Filament\Account\Tests\Support\NumberLogin;
use Filament\Account\Tests\Support\SentMessages;
use Filament\Account\Tests\Support\TestUser;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::getPanel('admin')->boot();

    Account::setOption('login.email_first', true);
    Account::setOption('login.code.enabled', true);

    Notification::fake();

    $this->user = TestUser::query()->create(['name' => 'Célia Machava', 'email' => 'Celia@ted.co.mz', 'password' => Hash::make('segredo-da-celia')]);
});

/**
 * The code of the last "Sign in with a code" e-mail.
 */
function loginCodeSent(): ?string
{
    $code = null;

    Notification::assertSentOnDemand(LoginCodeNotification::class, function (LoginCodeNotification $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    return $code;
}

/**
 * A button under the login form.
 */
function loginAction(string $name): TestAction
{
    return TestAction::make($name)->schemaComponent('form-actions', 'content');
}

function turnOnSmsSecondStep(TestUser $user): void
{
    $user->accountContacts()->create(['type' => Contact::PHONE, 'value' => '+258843124580', 'is_primary' => true, 'verified_at' => now()]);
    SmsAuthentication::make()->enable($user);
}

// E-mail first ------------------------------------------------------------------

it('shows the password only after the e-mail', function () {
    Livewire::test(Login::class)
        ->assertFormFieldHidden('password')
        ->set('data.email', 'celia@ted.co.mz')
        ->call('authenticate')
        ->assertHasNoErrors()
        ->assertSet('passwordRequested', true)
        ->assertFormFieldVisible('password');

    expect(auth()->check())->toBeFalse();
});

it('asks for the e-mail before showing the password', function () {
    Livewire::test(Login::class)
        ->set('data.email', 'celia')
        ->call('authenticate')
        ->assertSet('passwordRequested', false)
        ->assertNotified(__('filament-account::login.email_first'));
});

it('signs in with the password once it shows', function () {
    Livewire::test(Login::class)
        ->set('data.email', 'Celia@ted.co.mz')
        ->call('authenticate')
        ->set('data.password', 'segredo-da-celia')
        ->call('authenticate')
        ->assertHasNoErrors();

    expect(auth()->id())->toBe($this->user->getKey());
});

it('keeps Filament\'s login when the options are off', function () {
    Account::setOption('login.email_first', false);
    Account::setOption('login.code.enabled', false);

    Livewire::test(Login::class)
        ->assertFormFieldVisible('password')
        ->assertActionDoesNotExist(loginAction('requestCode'))
        ->set('data.email', 'Celia@ted.co.mz')
        ->set('data.password', 'segredo-da-celia')
        ->call('authenticate');

    expect(auth()->id())->toBe($this->user->getKey());
});

// Sign in with a code -----------------------------------------------------------

it('shows the code buttons as the code is asked for', function () {
    Livewire::test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->assertActionVisible(loginAction('requestCode'))
        ->assertActionDoesNotExist(loginAction('confirmCode'))
        ->assertActionDoesNotExist(loginAction('usePassword'));

    Livewire::test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->call('requestCode')
        ->assertActionDoesNotExist(loginAction('requestCode'))
        ->assertActionVisible(loginAction('confirmCode'))
        ->assertActionVisible(loginAction('usePassword'));
});

it('sends a code and signs in with it', function () {
    $component = Livewire::test(Login::class)
        ->set('data.email', 'celia@TED.co.mz')
        ->callAction(loginAction('requestCode'))
        ->assertSet('codeRequested', true)
        ->assertNotified(__('filament-account::login.code.sent'))
        ->assertFormFieldVisible('code')
        ->assertFormFieldHidden('password');

    $code = loginCodeSent();

    expect($code)->toMatch('/^\d{6}$/')
        ->and(LoginCode::query()->sole()->code_hash)->toBe(hash('sha256', $code))
        ->and(LoginCode::query()->sole()->email)->toBe('celia@ted.co.mz');

    $component
        ->set('data.code', $code)
        ->callAction(loginAction('confirmCode'))
        ->assertRedirect(Filament::getUrl());

    expect(auth()->id())->toBe($this->user->getKey())
        ->and(LoginCode::query()->sole()->consumed_at)->not->toBeNull();
});

it('confirms the code with Enter', function () {
    $component = Livewire::test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->call('requestCode');

    $component->set('data.code', loginCodeSent())->call('authenticate');

    expect(auth()->id())->toBe($this->user->getKey());
});

it('gives the same answer for an e-mail with no account and sends nothing', function () {
    Livewire::test(Login::class)
        ->set('data.email', 'ninguem@ted.co.mz')
        ->call('requestCode')
        ->assertSet('codeRequested', true)
        ->assertNotified(__('filament-account::login.code.sent'));

    Notification::assertNothingSent();
    expect(LoginCode::query()->count())->toBe(0);
});

it('makes the person wait before another code', function () {
    $this->freezeTime();

    $component = Livewire::test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->call('requestCode')
        ->call('requestCode');

    $component->assertNotified(__('filament-account::login.code.wait', ['seconds' => 60]));
    expect(LoginCode::query()->count())->toBe(1);

    $this->travel(61)->seconds();

    $component->call('requestCode');

    expect(LoginCode::query()->count())->toBe(2)
        ->and(LoginCode::query()->whereNull('consumed_at')->count())->toBe(1);
});

it('keeps no code when the e-mail fails, so the person can ask again', function () {
    Notification::swap(new class
    {
        public function send(mixed ...$arguments): never
        {
            throw new RuntimeException('The mail server is down.');
        }
    });

    expect(fn () => LoginCodes::send('celia@ted.co.mz'))->toThrow(RuntimeException::class);

    expect(LoginCode::query()->count())->toBe(0)
        ->and(LoginCodes::secondsToWait('celia@ted.co.mz'))->toBe(0);
});

it('does not show the mail server\'s error on the login page', function () {
    Notification::swap(new class
    {
        public function send(mixed ...$arguments): never
        {
            throw new RuntimeException('Connection to smtp.internal.example:587 refused.');
        }
    });

    Livewire::test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->call('requestCode')
        ->assertSet('codeRequested', false)
        ->assertNotified(__('filament-account::login.code.not_sent'));

    expect(LoginCode::query()->count())->toBe(0);
});

it('refuses a wrong code and counts the attempts', function () {
    $component = Livewire::test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->call('requestCode');

    $right = loginCodeSent();
    $wrong = $right === '111111' ? '222222' : '111111';

    foreach (range(1, 5) as $attempt) {
        $component->set('data.code', $wrong)->call('signInWithCode')->assertNotified(__('filament-account::login.code.wrong'));
    }

    $component->set('data.code', $right)->call('signInWithCode')->assertNotified(__('filament-account::login.code.no_attempts_left'));

    expect(auth()->check())->toBeFalse()
        ->and(LoginCode::query()->sole()->attempts)->toBe(5);
});

it('refuses an expired code', function () {
    $component = Livewire::test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->call('requestCode');

    $this->travel(11)->minutes();

    $component->set('data.code', loginCodeSent())->call('signInWithCode')->assertNotified(__('filament-account::login.code.expired'));

    expect(auth()->check())->toBeFalse();
});

it('goes back to the password', function () {
    Livewire::test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->call('requestCode')
        ->callAction(loginAction('usePassword'))
        ->assertSet('codeRequested', false)
        ->assertSet('passwordRequested', true)
        ->assertFormFieldVisible('password')
        ->assertFormFieldHidden('code');
});

it('takes the minutes, the wait and the attempts from the plugin', function () {
    Account::setOption('login.code.minutes', 15);
    Account::setOption('login.code.resend_seconds', 30);
    Account::setOption('login.code.attempts', 3);

    expect(LoginCodes::minutes())->toBe(15)
        ->and(LoginCodes::resendSeconds())->toBe(30)
        ->and(LoginCodes::attempts())->toBe(3);
});

// Something else than an e-mail -------------------------------------------------------

it('sends the code to the account\'s e-mail when a subclass takes a number', function () {
    $number = 'M-'.$this->user->getKey();

    $component = Livewire::test(NumberLogin::class)
        ->set('data.email', $number)
        ->call('requestCode')
        ->assertSet('codeRequested', true);

    Notification::assertSentOnDemand(LoginCodeNotification::class, fn ($notification, $channels, $notifiable): bool => $notifiable->routes['mail'] === 'celia@ted.co.mz');
    expect(LoginCode::query()->sole()->email)->toBe('celia@ted.co.mz');

    $component->set('data.code', loginCodeSent())->call('signInWithCode');

    expect(auth()->id())->toBe($this->user->getKey());
});

it('signs in with the password and a number when a subclass takes one', function () {
    Livewire::test(NumberLogin::class)
        ->set('data.email', 'M-'.$this->user->getKey())
        ->call('authenticate')
        ->assertSet('passwordRequested', true)
        ->set('data.password', 'segredo-da-celia')
        ->call('authenticate')
        ->assertHasNoErrors();

    expect(auth()->id())->toBe($this->user->getKey());
});

it('warns with the subclass\'s message before the identifier', function () {
    Livewire::test(NumberLogin::class)
        ->set('data.email', 'celia')
        ->call('requestCode')
        ->assertNotified('Type the e-mail or the member number.');

    Notification::assertNothingSent();
});

// The code replaces the password, never the second step ---------------------------

it('asks for the second step after the code', function () {
    turnOnSmsSecondStep($this->user);

    $component = Livewire::test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->call('requestCode');

    $component->set('data.code', loginCodeSent())->call('signInWithCode');

    expect(auth()->check())->toBeFalse()
        ->and($component->get('codeConfirmedFor'))->not->toBeNull()
        ->and($component->get('userUndertakingMultiFactorAuthentication'))->not->toBeNull()
        ->and(SentMessages::code())->not->toBeNull();

    $component
        ->set('data.multiFactor.'.SmsAuthentication::ID.'.code', SentMessages::code())
        ->set('trustThisDevice', true)
        ->call('authenticate')
        ->assertHasNoErrors();

    expect(auth()->id())->toBe($this->user->getKey())
        ->and(TrustedDevice::query()->count())->toBe(1);
});

it('refuses a wrong second step after the code', function () {
    turnOnSmsSecondStep($this->user);

    $component = Livewire::test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->call('requestCode');

    $component->set('data.code', loginCodeSent())->call('signInWithCode');

    $component
        ->set('data.multiFactor.'.SmsAuthentication::ID.'.code', '000000')
        ->call('authenticate')
        ->assertHasErrors();

    expect(auth()->check())->toBeFalse();
});

it('skips the second step after the code on a trusted device', function () {
    turnOnSmsSecondStep($this->user);
    $token = 'token-do-aparelho-da-celia';

    TrustedDevice::query()->create([
        'user_type' => $this->user->getMorphClass(),
        'user_id' => $this->user->getKey(),
        'token' => hash('sha256', $token),
        'trusted_until' => now()->addDays(30),
    ]);

    $component = Livewire::withCookies([TrustedDevices::COOKIE => $token])
        ->test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->call('requestCode');

    $component->set('data.code', loginCodeSent())->call('signInWithCode');

    expect(auth()->id())->toBe($this->user->getKey())
        ->and(SentMessages::$messages)->toBe([]);
});

it('does not let the browser set the account whose code was confirmed', function () {
    Livewire::test(Login::class)->set('codeConfirmedFor', encrypt($this->user->getKey()));
})->throws(CannotUpdateLockedPropertyException::class);

// Sign in with Google or Microsoft ---------------------------------------------------

it('finds the account by the provider\'s e-mail only with providerSignIn()', function () {
    $controller = app(ConnectedAccountController::class);

    $controller->signInGuest('google', 'Google', 'g-123', 'celia@ted.co.mz');
    expect(auth()->check())->toBeFalse();

    Account::setOption('login.providers.by_email', true);

    $controller->signInGuest('google', 'Google', 'g-123', 'CELIA@ted.co.mz');
    expect(auth()->id())->toBe($this->user->getKey());
});

it('never creates an account for an unknown e-mail', function () {
    Account::setOption('login.providers.by_email', true);

    app(ConnectedAccountController::class)->signInGuest('google', 'Google', 'g-999', 'ninguem@ted.co.mz');

    expect(auth()->check())->toBeFalse()
        ->and(TestUser::query()->count())->toBe(1);
});

it('leaves the second step to the provider only when told to', function () {
    turnOnSmsSecondStep($this->user);

    ConnectedAccount::query()->create([
        'user_type' => $this->user->getMorphClass(),
        'user_id' => $this->user->getKey(),
        'provider' => 'google',
        'provider_id' => 'g-123',
        'email' => 'celia@ted.co.mz',
    ]);

    $controller = app(ConnectedAccountController::class);

    $controller->signInGuest('google', 'Google', 'g-123', 'celia@ted.co.mz');
    expect(auth()->check())->toBeFalse();

    Account::setOption('login.providers.skip_two_factor', true);

    $controller->signInGuest('google', 'Google', 'g-123', 'celia@ted.co.mz');
    expect(auth()->id())->toBe($this->user->getKey());
});

it('prunes the old codes', function () {
    LoginCodes::send('celia@ted.co.mz');

    $this->travel(2)->days();

    expect(LoginCodes::prune())->toBe(1)
        ->and(LoginCode::query()->count())->toBe(0);
});
