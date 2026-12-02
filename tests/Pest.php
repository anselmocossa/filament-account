<?php

use Filament\Account\Tests\Support\SentMessages;
use Filament\Account\Tests\Support\TestUser;
use Filament\Account\Tests\TestCase;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;

uses(TestCase::class)->in(__DIR__.'/Feature', __DIR__.'/Unit');

uses()->beforeEach(fn () => SentMessages::reset())->in(__DIR__.'/Feature', __DIR__.'/Unit');

function signIn(string $name = 'Célia Machava', string $email = 'celia.machava@ted.co.mz'): TestUser
{
    $user = TestUser::query()->create([
        'name' => $name,
        'email' => $email,
        'password' => Hash::make('segredo-da-celia'),
    ]);

    auth()->login($user);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    return $user;
}

/**
 * Marks the password as typed a moment ago, so sensitive actions open directly.
 */
function confirmIdentity(): void
{
    session(['auth.password_confirmed_at' => time()]);
}
