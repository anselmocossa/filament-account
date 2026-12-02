<?php

namespace Filament\Account\Pages;

use Filament\Account\Account;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;

/**
 * Groups the account pages under /{panel}/account, with their own menu on
 * the left (a select on small screens) and out of the panel's navigation.
 */
class AccountCluster extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    protected static bool $shouldRegisterNavigation = false;

    public static function getSlug(?Panel $panel = null): string
    {
        return (string) Account::option('slug', 'account');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament-account::account.heading');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('filament-account::account.cluster');
    }

    public function mount(): void
    {
        foreach (static::getClusteredComponents() as $component) {
            if ($component::canAccess()) {
                $this->redirect($component::getUrl(), navigate: true);

                return;
            }
        }

        abort(404);
    }
}
