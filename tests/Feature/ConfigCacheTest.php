<?php

use Filament\Account\Account;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Arr;

it('keeps closures and objects out of the config so config:cache works', function () {
    Filament::getPanel('admin')->boot();

    $notCacheable = collect(Arr::dot(config('account')))
        ->filter(fn (mixed $value): bool => is_object($value))
        ->keys()
        ->all();

    expect($notCacheable)->toBe([])
        ->and(Account::option('senders.sms'))->toBeInstanceOf(Closure::class);
});

it('does not carry one panel\'s options into the next panel booted in the same process', function () {
    Filament::getPanel('admin')->boot();
    $smsSender = Account::option('senders.sms');

    Account::setOption('profile.fields', [TextInput::make('pin')]);
    Account::setOption('pages.api_keys', false);

    Account::resetOptions();

    expect(Account::option('profile.fields'))->toBeNull()
        ->and(Account::option('pages.api_keys'))->toBe(config('account.pages.api_keys'))
        ->and(config('account.pages.api_keys'))->toBeTrue()
        ->and($smsSender)->toBeInstanceOf(Closure::class);
});
