<?php

use Filament\Account\Account;
use Filament\Account\Http\Middleware\ApplyPreferences;
use Filament\Account\Models\Activity;
use Filament\Account\Pages\Preferences;
use Filament\Account\Pages\Security;
use Filament\Support\Facades\FilamentTimezone;
use Livewire\Livewire;

it('saves every preference and reads it back', function () {
    $user = signIn();

    Livewire::test(Preferences::class)
        ->set('timezone', 'Africa/Maputo')
        ->set('dateFormat', 'ymd_dash')
        ->set('numberFormat', 'comma_dot')
        ->call('setTimeFormat', '12')
        ->call('setWeekStart', 'sunday')
        ->set('autoTimezone', true)
        ->set('landing', 'dashboard');

    $saved = Account::settings($user)->fresh()->preferences;

    expect($saved)->toMatchArray([
        'timezone' => 'Africa/Maputo',
        'date_format' => 'ymd_dash',
        'number_format' => 'comma_dot',
        'time_format' => '12',
        'week_start' => 'sunday',
        'auto_timezone' => true,
        'landing' => 'dashboard',
    ]);

    Livewire::test(Preferences::class)
        ->assertSet('timezone', 'Africa/Maputo')
        ->assertSet('dateFormat', 'ymd_dash')
        ->assertSet('timeFormat', '12')
        ->assertSet('weekStart', 'sunday')
        ->assertSet('autoTimezone', true);

    expect(Activity::query()->where('event', 'preferences.updated')->exists())->toBeTrue();
});

it('ignores values it does not offer', function () {
    $user = signIn();

    Livewire::test(Preferences::class)
        ->set('locale', 'xx')
        ->set('timezone', 'Mars/Olympus')
        ->set('dateFormat', 'nope')
        ->set('landing', 'https://example.com/evil');

    $saved = Account::settings($user)->fresh()->preferences;

    expect($saved['locale'])->toBeIn(['pt', 'en'])
        ->and($saved['timezone'])->not->toBe('Mars/Olympus')
        ->and($saved['date_format'])->toBe('dmy_slash')
        ->and($saved['landing'])->toBe('last');
});

it('reloads the page when the language changes', function () {
    signIn();

    Livewire::test(Preferences::class)
        ->set('locale', 'en')
        ->assertRedirect(Preferences::getUrl());
});

it('saves the accessibility switches and writes them in the head', function () {
    $user = signIn();

    Livewire::test(Preferences::class)
        ->toggle('accessibility.larger_text')
        ->toggle('accessibility.reduce_motion');

    expect(Account::settings($user)->fresh()->preferences['accessibility'])->toBe([
        'larger_text' => true,
        'more_contrast' => false,
        'underline_links' => false,
        'reduce_motion' => true,
    ]);

    expect(ApplyPreferences::headScript())
        ->toContain('fi-account-larger-text')
        ->toContain('fi-account-reduce-motion')
        ->not->toContain('fi-account-more-contrast');
});

it('applies the language and the timezone on the next request', function () {
    $user = signIn();

    Account::settings($user)->forceFill(['preferences' => ['locale' => 'en', 'timezone' => 'Pacific/Auckland']])->save();

    $this->get(Security::getUrl())->assertOk();

    expect(app()->getLocale())->toBe('en')
        ->and(FilamentTimezone::get())->toBe('Pacific/Auckland');
});

it('leaves the language and timezone alone when applying is off', function () {
    $user = signIn();
    config(['account.preferences.apply' => false]);

    Account::settings($user)->forceFill(['preferences' => ['locale' => 'en', 'timezone' => 'Pacific/Auckland']])->save();

    $this->get(Security::getUrl())->assertOk();

    expect(app()->getLocale())->toBe('pt');
});

it('takes the timezone of the device when the person travels', function () {
    $user = signIn();

    Account::settings($user)->forceFill(['preferences' => ['timezone' => 'Africa/Maputo', 'auto_timezone' => true]])->save();

    $this->withHeader('Cookie', ApplyPreferences::TIMEZONE_COOKIE.'=Europe%2FLisbon')->get(Security::getUrl())->assertOk();

    expect(FilamentTimezone::get())->toBe('Europe/Lisbon');

    expect(ApplyPreferences::headScript())->toContain(ApplyPreferences::TIMEZONE_COOKIE);
});

it('ignores a device timezone that does not exist', function () {
    $user = signIn();

    Account::settings($user)->forceFill(['preferences' => ['timezone' => 'Africa/Maputo', 'auto_timezone' => true]])->save();

    $this->withHeader('Cookie', ApplyPreferences::TIMEZONE_COOKIE.'=Mars%2FOlympus')->get(Security::getUrl())->assertOk();

    expect(FilamentTimezone::get())->toBe('Africa/Maputo');
});

it('syncs the timezone from the device only when the switch is on', function () {
    $user = signIn();

    Livewire::test(Preferences::class)
        ->set('timezone', 'Africa/Maputo')
        ->call('syncTimezone', 'Europe/Lisbon')
        ->assertSet('timezone', 'Africa/Maputo')
        ->set('autoTimezone', true)
        ->call('syncTimezone', 'Europe/Lisbon')
        ->assertSet('timezone', 'Europe/Lisbon');

    expect(Account::settings($user)->fresh()->preferences['timezone'])->toBe('Europe/Lisbon');
});

it('sends the first visit of a session to the chosen page', function () {
    $user = signIn();

    Account::settings($user)->forceFill(['preferences' => ['landing' => Security::getUrl()]])->save();

    $this->get('/admin')->assertRedirect(Security::getUrl());

    // Only once per session.
    $this->get('/admin')->assertOk();
});

it('sends the first visit to the last page opened', function () {
    signIn();

    $this->get(Security::getUrl())->assertOk();

    session()->forget('account.landed');

    $this->get('/admin')->assertRedirect(Security::getUrl());
});

it('does not redirect to another site', function () {
    $user = signIn();

    Account::settings($user)->forceFill(['preferences' => ['landing' => 'https://example.com/evil']])->save();

    $this->get('/admin')->assertOk();
});

it('shows how dates, hours and amounts will look', function () {
    signIn();

    $component = Livewire::test(Preferences::class)
        ->set('dateFormat', 'ymd_dash')
        ->call('setTimeFormat', '12')
        ->set('numberFormat', 'space_comma');

    $preview = $component->instance()->preview();

    expect($preview['date'])->toMatch('/^\d{4}-\d{2}-\d{2}$/')
        ->and($preview['time'])->toMatch('/^\d{2}:\d{2} (AM|PM)$/')
        ->and($preview['amount'])->toBe('86 420,00 MT');
});

it('works out the timezone labels from the identifiers', function () {
    signIn();

    $labels = Livewire::test(Preferences::class)->instance()->timezoneOptions();

    expect($labels['Africa/Maputo'])->toBe('Maputo (CAT, UTC+02:00)');
});

it('offers only the configured timezones', function () {
    signIn();
    config(['account.preferences.timezones' => ['Africa/Maputo', 'Europe/Lisbon', 'Mars/Olympus']]);

    expect(Livewire::test(Preferences::class)->instance()->timezoneIds())->toBe(['Africa/Maputo', 'Europe/Lisbon']);
});

it('hides the theme choice when Grafite is not installed', function () {
    signIn();

    $this->get(Preferences::getUrl())
        ->assertOk()
        ->assertDontSee(__('filament-account::preferences.appearance.theme_help'));
});
