<?php

use Filament\Account\Account;
use Filament\Account\Auth\TrustedDevices;
use Filament\Account\Models\Activity;
use Filament\Account\Models\Device;
use Filament\Account\Models\TrustedDevice;
use Filament\Account\Pages\Profile;
use Filament\Account\Pages\Security;
use Filament\Account\Security\SecurityCheckup;
use Filament\Account\Tests\Support\TestUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;

function deviceFor($user, array $attributes = []): Device
{
    return Device::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'session_id' => Str::random(40),
        'ip_address' => '41.220.201.7',
        'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36 Edg/131.0',
        'location' => 'Nampula, Moçambique',
        'last_active_at' => now()->subHours(2),
        ...$attributes,
    ]);
}

it('shows the check-up, the ways to sign in, the two steps and the devices', function () {
    $user = signIn();
    deviceFor($user, ['session_id' => session()->getId()]);

    Livewire::test(Security::class)
        ->assertSee('Verificação de segurança')
        ->assertSee('Formas de entrar')
        ->assertSee('Verificação em dois passos')
        ->assertSee('Aparelhos com sessão iniciada')
        ->assertSee('Actividade recente')
        ->assertSee('Confirmação de identidade')
        ->assertSee('Avisos por e-mail');
});

it('counts the recommendations done', function () {
    $user = signIn();

    expect(SecurityCheckup::score($user))->toBe(['done' => 2, 'total' => 5]);

    Livewire::test(Security::class)
        ->assertSee('2 de 5 recomendações cumpridas.')
        ->assertSee('Configure uma aplicação de autenticação')
        ->assertSee('Adicione um telefone ou e-mail de recuperação');

    expect(Security::getNavigationBadge())->toBe('3');
});

it('flags a session unused for too long', function () {
    $user = signIn();
    deviceFor($user, ['last_active_at' => now()->subDays(38)]);

    Livewire::test(Security::class)
        ->assertSee('Uma sessão sem uso há 38 dias')
        ->assertSee('Sem uso há 38 dias');
});

it('changes the password and ends the other sessions', function () {
    $user = signIn();
    $other = deviceFor($user);

    Livewire::test(Security::class)
        ->callAction('changePassword', data: [
            'current_password' => 'segredo-da-celia',
            'password' => 'nova-palavra-passe-2026',
            'password_confirmation' => 'nova-palavra-passe-2026',
            'end_other_sessions' => true,
        ])
        ->assertHasNoActionErrors();

    expect(Hash::check('nova-palavra-passe-2026', $user->refresh()->password))->toBeTrue()
        ->and(Account::settings($user)->refresh()->password_changed_at)->not->toBeNull()
        ->and($other->refresh()->ended_at)->not->toBeNull()
        ->and(Activity::query()->where('event', 'security.password_changed')->exists())->toBeTrue();
});

it('refuses a wrong current password', function () {
    $user = signIn();

    Livewire::test(Security::class)
        ->callAction('changePassword', data: [
            'current_password' => 'errada',
            'password' => 'nova-palavra-passe-2026',
            'password_confirmation' => 'nova-palavra-passe-2026',
        ])
        ->assertHasActionErrors(['current_password']);

    expect(Hash::check('segredo-da-celia', $user->refresh()->password))->toBeTrue();
});

it('shows the password meter while typing', function () {
    signIn();

    Livewire::test(Security::class)
        ->mountAction('changePassword')
        ->set('mountedActions.0.data.password', 'abc123')
        ->assertMountedActionModalSee(['6 caracteres (mínimo 8)', 'Letras e números']);
});

it('ends the session on another device', function () {
    $user = signIn();
    $other = deviceFor($user);

    Livewire::test(Security::class)
        ->assertSee('Nampula, Moçambique')
        ->callAction('endDevice', arguments: ['device' => $other->getKey()]);

    expect($other->refresh()->ended_at)->not->toBeNull()
        ->and(Activity::query()->where('event', 'security.session_ended')->exists())->toBeTrue();
});

it('does not end a device of someone else', function () {
    signIn();
    $stranger = TestUser::query()->create(['name' => 'Outra', 'email' => 'outra@ted.co.mz', 'password' => Hash::make('x')]);
    $device = deviceFor($stranger);

    expect(fn () => Livewire::test(Security::class)->callAction('endDevice', arguments: ['device' => $device->getKey()]))
        ->toThrow(Exception::class);

    expect($device->refresh()->ended_at)->toBeNull();
});

it('asks for the password before ending the other sessions', function () {
    $user = signIn();
    $other = deviceFor($user);
    confirmIdentity();

    Livewire::test(Security::class)
        ->callAction('endOtherSessions', data: ['password' => 'errada'])
        ->assertHasActionErrors(['password']);

    expect($other->refresh()->ended_at)->toBeNull();

    Livewire::test(Security::class)
        ->callAction('endOtherSessions', data: ['password' => 'segredo-da-celia'])
        ->assertHasNoActionErrors();

    expect($other->refresh()->ended_at)->not->toBeNull()
        ->and(Activity::query()->where('event', 'security.other_sessions_ended')->exists())->toBeTrue();
});

it('confirms the identity before turning on the code by SMS', function () {
    signIn();

    Livewire::test(Security::class)
        ->mountAction('enableSms')
        ->assertActionMounted('confirmIdentity');
});

it('sends to the profile to add a phone before the code by SMS', function () {
    signIn();
    $this->get(Security::getUrl())->assertOk();
    confirmIdentity();

    Livewire::test(Security::class)
        ->callAction('enableSms')
        ->assertRedirect(Profile::getUrl(['action' => 'addPhone']));
});

it('turns trusted devices off and forgets the ones trusted', function () {
    $user = signIn();
    TrustedDevice::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'token' => hash('sha256', 'token'),
        'trusted_until' => now()->addDays(30),
    ]);

    expect(TrustedDevices::allowedFor($user))->toBeTrue();

    Livewire::test(Security::class)->call('toggleTrustedDevices');

    Account::forgetSettings();

    expect(TrustedDevices::allowedFor($user))->toBeFalse()
        ->and(TrustedDevice::query()->count())->toBe(0)
        ->and(Activity::query()->where('event', 'security.trusted_devices_off')->exists())->toBeTrue();
});

it('lists the recent activity in words', function () {
    $user = signIn();
    Activity::query()->delete();
    Account::log($user, 'security.password_changed');

    Livewire::test(Security::class)
        ->assertSee('Alterou a palavra-passe')
        ->assertSee('Ver toda a actividade');
});

it('hides "end the other sessions" when this is the only device', function () {
    $user = signIn();
    deviceFor($user, ['session_id' => session()->getId()]);

    Livewire::test(Security::class)
        ->assertActionHidden('endOtherSessions')
        ->assertDontSee('Terminar as outras sessões');
});

it('keeps one line for many preference changes in a row', function () {
    $user = signIn();
    Activity::query()->delete();

    Account::log($user, 'preferences.updated', ['locale' => 'pt']);
    Account::log($user, 'preferences.updated', ['timezone' => 'Africa/Maputo']);

    expect(Activity::query()->where('event', 'preferences.updated')->count())->toBe(1)
        ->and(Activity::query()->value('properties'))->toBe(['locale' => 'pt', 'timezone' => 'Africa/Maputo']);
});
