<?php

namespace Filament\Account\Support;

use Filament\Account\Account;
use Filament\Account\Pages\Notifications;
use Filament\Account\Pages\Profile;
use Filament\Account\Pages\Security;
use Filament\Account\Security\SecurityCheckup;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * "My account" in place of Filament's "Profile", and the two shortcuts.
 */
class UserMenu
{
    public static function profileItem(Action $action): Action
    {
        return $action
            ->label(__('filament-account::account.user_menu.account'))
            ->icon(Heroicon::OutlinedUserCircle)
            ->url(fn (): ?string => Profile::canAccess() ? Profile::getUrl() : null);
    }

    /**
     * @return array<int, \Closure(): Action>
     */
    public static function shortcuts(): array
    {
        return [
            fn (): Action => Action::make('accountSecurity')
                ->label(__('filament-account::account.user_menu.security'))
                ->icon(Heroicon::OutlinedShieldCheck)
                ->url(fn (): string => Security::getUrl())
                ->badge(function (): ?string {
                    $user = Account::user();

                    if ($user === null) {
                        return null;
                    }

                    ['done' => $done, 'total' => $total] = SecurityCheckup::score($user);

                    return __('filament-account::account.user_menu.score', ['done' => $done, 'total' => $total]);
                })
                ->badgeColor(function (): string {
                    $user = Account::user();

                    if ($user === null) {
                        return 'gray';
                    }

                    ['done' => $done, 'total' => $total] = SecurityCheckup::score($user);

                    return $done < $total ? 'warning' : 'success';
                })
                ->sort(1)
                ->visible(fn (): bool => (bool) Account::option('user_menu.security', true) && Security::canAccess()),
            fn (): Action => Action::make('accountNotifications')
                ->label(__('filament-account::account.user_menu.notifications'))
                ->icon(Heroicon::OutlinedBell)
                ->url(fn (): string => Notifications::getUrl())
                ->badge(function (): ?string {
                    $count = static::unreadNotifications();

                    return $count > 0 ? __('filament-account::account.user_menu.unread', ['count' => $count]) : null;
                })
                ->sort(2)
                ->visible(fn (): bool => (bool) Account::option('user_menu.notifications', true) && Notifications::canAccess()),
        ];
    }

    public static function unreadNotifications(): int
    {
        $user = Account::user();

        if ($user === null || ! method_exists($user, 'unreadNotifications')) {
            return 0;
        }

        try {
            return Schema::hasTable('notifications') ? $user->unreadNotifications()->count() : 0;
        } catch (Throwable) {
            return 0;
        }
    }
}
