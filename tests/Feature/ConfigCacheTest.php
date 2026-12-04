<?php

use Filament\Account\Account;
use Filament\Facades\Filament;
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
