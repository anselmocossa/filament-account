<?php

use Filament\Account\Account;
use Filament\Account\Models\Activity;
use Filament\Account\Models\Device;
use Filament\Account\Notifications\SecurityAlert;
use Filament\Account\Pages\Profile;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

it('records the device of the session on the first request', function () {
    $user = signIn();

    $this->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15 Chrome/131.0 Safari/537.36')
        ->get(Profile::getUrl())
        ->assertOk();

    $device = Device::query()->sole();

    expect($device->user_id)->toBe($user->getKey())
        ->and($device->agent()->label())->toBe('Chrome no macOS')
        ->and($device->ended_at)->toBeNull();
});

it('signs out a session ended from another device', function () {
    signIn();

    $this->get(Profile::getUrl())->assertOk();

    Device::query()->update(['ended_at' => now()]);

    $this->get(Profile::getUrl())->assertRedirect();
    expect(auth()->check())->toBeFalse();
});

it('logs the sign-in, the failure and the sign-out', function () {
    $user = signIn();
    Activity::query()->delete();

    event(new Login('web', $user, false));
    event(new Failed('web', $user, ['email' => $user->email]));
    event(new Logout('web', $user));

    expect(Activity::query()->pluck('event')->all())
        ->toBe(['access.signed_in', 'access.failed', 'access.signed_out'])
        ->and(Activity::query()->where('event', 'access.failed')->value('is_suspicious'))->toBeTruthy();
});

it('alerts by e-mail at the third failed attempt', function () {
    Notification::fake();
    $user = signIn();

    foreach (range(1, 4) as $attempt) {
        event(new Failed('web', $user, ['email' => $user->email]));
    }

    Notification::assertSentToTimes($user, SecurityAlert::class, 1);
});

it('ends every session when the person says it was not them', function () {
    $user = signIn();
    $this->get(Profile::getUrl());

    $activity = Account::log($user, 'access.new_device');
    $url = URL::temporarySignedRoute('filament-account.not-me', now()->addDay(), ['activity' => $activity->getKey()]);

    $this->get($url)->assertOk();

    expect($activity->refresh()->review)->toBe('not_me')
        ->and(Device::query()->whereNull('ended_at')->count())->toBe(0);
});
