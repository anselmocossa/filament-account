<?php

namespace Filament\Account\Tests\Support;

use Filament\Account\Auth\Pages\Login;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/**
 * A login that also takes a member number ("M-" and digits) in place of the
 * e-mail, as a school portal takes the student number.
 */
class NumberLogin extends Login
{
    // A number is not an e-mail: the field drops the e-mail rule.
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')->label('E-mail or member number')->required()->live(debounce: 400);
    }

    protected function identifierReady(mixed $typed): bool
    {
        return parent::identifierReady($typed) || (is_string($typed) && preg_match('/^M-\d+$/', trim($typed)) === 1);
    }

    protected function emailForSignIn(string $typed): string
    {
        if (preg_match('/^M-(\d+)$/', trim($typed), $match) === 1) {
            return mb_strtolower((string) TestUser::query()->find((int) $match[1])?->email);
        }

        return parent::emailForSignIn($typed);
    }

    protected function identifierMissingMessage(): string
    {
        return 'Type the e-mail or the member number.';
    }
}
