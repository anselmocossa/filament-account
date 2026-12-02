<?php

namespace Filament\Account\Pages;

use Filament\Account\Account;
use Filament\Account\Concerns\ConfirmsIdentity;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * The frame every account page shares: the "My account" heading, the
 * cluster's menu on the left, cards in the middle and a summary on the right.
 */
abstract class AccountPage extends Page
{
    use ConfirmsIdentity;

    protected static ?string $cluster = AccountCluster::class;

    /**
     * The page's key in config('account.pages') and its translation file.
     */
    protected static string $key = '';

    /**
     * personal, developers or log.
     */
    protected static string $group = 'personal';

    public static function getKey(): string
    {
        return static::$key;
    }

    public static function canAccess(): bool
    {
        return Account::user() !== null && Account::pageEnabled(static::$key);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('filament-account::account.groups.'.static::$group);
    }

    public static function getNavigationLabel(): string
    {
        return __('filament-account::account.pages.'.static::$key);
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return str_replace('_', '-', static::$key);
    }

    public function getTitle(): string|Htmlable
    {
        return static::getNavigationLabel();
    }

    public function getHeading(): string|Htmlable
    {
        return __('filament-account::account.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('filament-account::account.subheading');
    }

    /**
     * The signed-in person (the account area never shows anyone else).
     */
    public function user(): Model
    {
        $user = Account::user();

        abort_unless($user !== null, 403);

        return $user;
    }
}
