<?php

namespace Filament\Account;

use Filament\Account\ApiKeys\SanctumIntegration;
use Filament\Account\Commands\PruneCommand;
use Filament\Account\Commands\SendDigestsCommand;
use Filament\Account\Commands\WarnExpiringKeysCommand;
use Filament\Account\Listeners\RecordAccess;
use Filament\Account\Notifications\NotificationRouter;
use Filament\Account\Webhooks\WebhookDispatcher;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class AccountServiceProvider extends PackageServiceProvider
{
    public const PACKAGE = 'anselmocossa/filament-account';

    /**
     * The stylesheets of the account area: the shared one and one per page.
     *
     * @var array<int, string>
     */
    public const STYLES = ['profile', 'security', 'notifications', 'preferences', 'api-keys', 'webhooks', 'mcp', 'activity'];

    public function configurePackage(Package $package): void
    {
        $package
            ->name('filament-account')
            ->hasConfigFile('account')
            ->hasViews('filament-account')
            ->hasTranslations()
            ->hasMigrations(['2026_12_03_000001_create_account_tables', '2026_12_10_000001_create_account_login_codes_table'])
            ->runsMigrations()
            ->hasCommands([PruneCommand::class, SendDigestsCommand::class, WarnExpiringKeysCommand::class]);
    }

    public function packageRegistered(): void
    {
        Account::flushOptions();
        $this->app->singleton(NotificationRouter::class);
        $this->app->singleton(WebhookDispatcher::class);
    }

    public function packageBooted(): void
    {
        // Registered here so `php artisan filament:assets` publishes them;
        // only a panel with AccountPlugin links them.
        FilamentAsset::register([
            Css::make('filament-account', __DIR__.'/../resources/css/account.css')->loadedOnRequest(),
            ...array_map(
                fn (string $page): Css => Css::make("filament-account-{$page}", __DIR__."/../resources/css/{$page}.css")->loadedOnRequest(),
                static::STYLES,
            ),
        ], static::PACKAGE);

        Event::listen(Login::class, [RecordAccess::class, 'login']);
        Event::listen(Failed::class, [RecordAccess::class, 'failed']);
        Event::listen(Logout::class, [RecordAccess::class, 'logout']);
        Event::listen(PasswordReset::class, [RecordAccess::class, 'passwordReset']);

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        if (class_exists(Sanctum::class)) {
            SanctumIntegration::boot();
        }
    }
}
