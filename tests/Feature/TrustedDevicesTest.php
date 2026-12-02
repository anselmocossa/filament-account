<?php

use Filament\Account\Auth\Pages\Login;
use Filament\Account\Auth\SmsAuthentication;
use Filament\Account\Auth\TrustedDevices;
use Filament\Account\Models\Contact;
use Filament\Account\Models\TrustedDevice;
use Filament\Account\Tests\Support\SentMessages;
use Filament\Account\Tests\Support\TestUser;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::getPanel('admin')->boot();

    $this->user = TestUser::query()->create(['name' => 'Célia Machava', 'email' => 'celia@ted.co.mz', 'password' => Hash::make('segredo-da-celia')]);
    $this->user->accountContacts()->create(['type' => Contact::PHONE, 'value' => '+258843124580', 'is_primary' => true, 'verified_at' => now()]);
    SmsAuthentication::make()->enable($this->user);
});

it('uses the login with trusted devices on a panel with Filament\'s own login', function () {
    expect(Filament::getPanel('admin')->getLoginRouteAction())->toBe(Login::class);
});

it('asks for the code and trusts the device when asked to', function () {
    $component = Livewire::test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->set('data.password', 'segredo-da-celia')
        ->call('authenticate');

    expect(auth()->check())->toBeFalse()
        ->and(SentMessages::code())->not->toBeNull();

    $component
        ->set('data.multiFactor.'.SmsAuthentication::ID.'.code', SentMessages::code())
        ->set('trustThisDevice', true)
        ->call('authenticate')
        ->assertHasNoErrors();

    expect(auth()->id())->toBe($this->user->getKey())
        ->and(TrustedDevice::query()->count())->toBe(1)
        ->and(collect(Cookie::getQueuedCookies())->map->getName()->all())->toContain(TrustedDevices::COOKIE);
});

it('skips the code on a trusted device but still checks the password', function () {
    $token = 'token-do-aparelho-da-celia';

    TrustedDevice::query()->create([
        'user_type' => $this->user->getMorphClass(),
        'user_id' => $this->user->getKey(),
        'token' => hash('sha256', $token),
        'trusted_until' => now()->addDays(30),
    ]);

    Livewire::withCookies([TrustedDevices::COOKIE => $token])
        ->test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->set('data.password', 'errada')
        ->call('authenticate')
        ->assertHasErrors();

    expect(auth()->check())->toBeFalse();

    Livewire::withCookies([TrustedDevices::COOKIE => $token])
        ->test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->set('data.password', 'segredo-da-celia')
        ->call('authenticate');

    expect(auth()->id())->toBe($this->user->getKey())
        ->and(SentMessages::$messages)->toBe([])
        ->and(Filament::getPanel('admin')->getMultiFactorAuthenticationProviders())->toHaveKey(SmsAuthentication::ID);
});

it('does not trust an expired device', function () {
    $token = 'token-antigo';

    TrustedDevice::query()->create([
        'user_type' => $this->user->getMorphClass(),
        'user_id' => $this->user->getKey(),
        'token' => hash('sha256', $token),
        'trusted_until' => now()->subDay(),
    ]);

    Livewire::withCookies([TrustedDevices::COOKIE => $token])
        ->test(Login::class)
        ->set('data.email', 'celia@ted.co.mz')
        ->set('data.password', 'segredo-da-celia')
        ->call('authenticate');

    expect(auth()->check())->toBeFalse()
        ->and(SentMessages::code())->not->toBeNull();
});
