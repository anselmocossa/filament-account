<?php

use Filament\Account\Account;
use Filament\Account\Models\Activity;
use Filament\Account\Models\Contact;
use Filament\Account\Tests\Support\TestUser;

it('deletes an account once the grace period is over', function () {
    $user = signIn();
    $user->accountContacts()->create(['type' => Contact::EMAIL, 'value' => 'celia@gmail.com', 'verified_at' => now()]);
    Account::log($user, 'profile.deletion_requested');
    Account::settings($user)->forceFill(['deletion_requested_at' => now()->subDays(31)])->save();
    config(['account.profile.delete_account.enabled' => true, 'account.profile.delete_account.grace_days' => 30]);

    $this->artisan('account:prune')->assertSuccessful();

    expect(TestUser::query()->find($user->getKey()))->toBeNull()
        ->and(Contact::query()->count())->toBe(0)
        ->and(Activity::query()->where('user_id', $user->getKey())->count())->toBe(0);
});

it('keeps an account still within the grace period', function () {
    $user = signIn();
    Account::settings($user)->forceFill(['deletion_requested_at' => now()->subDays(5)])->save();
    config(['account.profile.delete_account.enabled' => true, 'account.profile.delete_account.grace_days' => 30]);

    $this->artisan('account:prune')->assertSuccessful();

    expect(TestUser::query()->find($user->getKey()))->not->toBeNull();
});

it('deletes through the app\'s own closure', function () {
    $user = signIn();
    Account::settings($user)->forceFill(['deletion_requested_at' => now()->subDays(40)])->save();
    $deleted = [];
    config([
        'account.profile.delete_account.enabled' => true,
        'account.profile.delete_account.using' => function ($person) use (&$deleted): void {
            $deleted[] = $person->getKey();
            $person->forceFill(['name' => 'Anónimo'])->save();
        },
    ]);

    $this->artisan('account:prune')->assertSuccessful();

    expect($deleted)->toBe([$user->getKey()])
        ->and($user->refresh()->name)->toBe('Anónimo');
});
