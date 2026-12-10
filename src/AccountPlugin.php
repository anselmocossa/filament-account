<?php

namespace Filament\Account;

use Closure;
use Filament\Account\Auth\LoginCodes;
use Filament\Account\Auth\Pages\Login;
use Filament\Account\Auth\SmsAuthentication;
use Filament\Account\Auth\TrustedDevices;
use Filament\Account\Http\Controllers\ConnectedAccountController;
use Filament\Account\Http\Middleware\ApplyPreferences;
use Filament\Account\Http\Middleware\TrackDevice;
use Filament\Account\Mcp\McpAuthorization;
use Filament\Account\Notifications\NotificationEvent;
use Filament\Account\Pages\AccountCluster;
use Filament\Account\Pages\Activity;
use Filament\Account\Pages\ApiKeys;
use Filament\Account\Pages\McpServer;
use Filament\Account\Pages\Notifications;
use Filament\Account\Pages\Preferences;
use Filament\Account\Pages\Profile;
use Filament\Account\Pages\Security;
use Filament\Account\Pages\Webhooks;
use Filament\Account\Support\UserMenu;
use Filament\Actions\Action;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Contracts\Plugin;
use Filament\Forms\Components\Field;
use Filament\Panel;
use Filament\Schemas\Components\Component;
use Filament\Support\Facades\FilamentAsset;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Laravel\Socialite\Facades\Socialite;

/**
 * The account area: Profile, Security, Notifications, Preferences, API keys,
 * Webhooks, MCP server and Activity, in place of the panel's profile page.
 *
 *     ->plugin(AccountPlugin::make())
 *     ->plugin(AccountPlugin::make()->smsAuthentication()->sendSmsUsing(fn ($phone, $text) => ...))
 *
 * Every method writes the matching key of config/account.php when the panel
 * registers, so commands and queued jobs see the same values.
 */
class AccountPlugin implements Plugin
{
    /**
     * @var array<string, mixed>
     */
    protected array $options = [];

    /**
     * @var array<string, class-string>
     */
    public const PAGES = [
        'profile' => Profile::class,
        'security' => Security::class,
        'notifications' => Notifications::class,
        'preferences' => Preferences::class,
        'api_keys' => ApiKeys::class,
        'webhooks' => Webhooks::class,
        'mcp' => McpServer::class,
        'activity' => Activity::class,
    ];

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'account';
    }

    protected function set(string $key, mixed $value): static
    {
        $this->options[$key] = $value;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    // General ------------------------------------------------------------------

    /**
     * The URL segment of the account area: /{panel}/{slug}/profile.
     */
    public function slug(string $slug): static
    {
        return $this->set('slug', trim($slug, '/'));
    }

    /**
     * Replaces the panel's "Profile" item with "My account", plus shortcuts to
     * Security (n of 5) and Notifications (n unread).
     */
    public function userMenu(bool $replaceProfile = true, bool $security = true, bool $notifications = true): static
    {
        return $this->set('user_menu', ['replace_profile' => $replaceProfile, 'security' => $security, 'notifications' => $notifications]);
    }

    // Pages --------------------------------------------------------------------

    public function profile(bool|Closure $condition = true): static
    {
        return $this->set('pages.profile', $condition);
    }

    public function security(bool|Closure $condition = true): static
    {
        return $this->set('pages.security', $condition);
    }

    public function notifications(bool|Closure $condition = true): static
    {
        return $this->set('pages.notifications', $condition);
    }

    public function preferences(bool|Closure $condition = true): static
    {
        return $this->set('pages.preferences', $condition);
    }

    public function apiKeys(bool|Closure $condition = true): static
    {
        return $this->set('pages.api_keys', $condition);
    }

    public function webhooks(bool|Closure $condition = true): static
    {
        return $this->set('pages.webhooks', $condition);
    }

    public function activity(bool|Closure $condition = true): static
    {
        return $this->set('pages.activity', $condition);
    }

    /**
     * The MCP server page. Pass the server's URL to turn it on.
     */
    public function mcp(string|bool|null $url = true, ?string $name = null, ?string $docsUrl = null): static
    {
        $this->set('pages.mcp', $url !== false && $url !== null);

        if (is_string($url)) {
            $this->set('mcp.url', $url);
        }

        if ($name !== null) {
            $this->set('mcp.name', $name);
        }

        if ($docsUrl !== null) {
            $this->set('mcp.docs_url', $docsUrl);
        }

        return $this;
    }

    // Profile ------------------------------------------------------------------

    public function avatar(bool $condition = true, ?string $disk = null, ?string $directory = null, ?int $maxKb = null): static
    {
        $this->set('profile.avatar.enabled', $condition);

        foreach (['disk' => $disk, 'directory' => $directory, 'max_kb' => $maxKb] as $key => $value) {
            if ($value !== null) {
                $this->set("profile.avatar.{$key}", $value);
            }
        }

        return $this;
    }

    /**
     * Extra fields of "Personal details": a list of Filament form components,
     * or a Closure returning one. A field is saved on the user when the users
     * table has the column, otherwise in the account settings.
     *
     * @param  array<Component|Field>|Closure  $fields
     */
    public function profileFields(array|Closure $fields): static
    {
        return $this->set('profile.fields', $fields);
    }

    public function contacts(bool $emails = true, bool $phones = true, ?int $max = null): static
    {
        $this->set('profile.contacts.emails', $emails);
        $this->set('profile.contacts.phones', $phones);

        return $max === null ? $this : $this->set('profile.contacts.max', $max);
    }

    /**
     * Country codes for new phones: ['MZ' => '+258', 'ZA' => '+27']. The first is the default.
     *
     * @param  array<string, string>|null  $countries
     */
    public function phoneCountries(?array $countries): static
    {
        return $this->set('profile.contacts.countries', $countries);
    }

    /**
     * Socialite drivers people may connect and sign in with: ['google', 'microsoft'].
     *
     * @param  array<int, string>  $providers
     */
    public function connectedAccounts(array $providers): static
    {
        return $this->set('profile.connected_accounts', $providers);
    }

    /**
     * "Download a copy". A Closure(Model $user): array<string, string|array>
     * turns it on and adds the application's own files to the ZIP.
     */
    public function dataExport(bool|Closure $condition = true): static
    {
        return $this->set('profile.data_export', $condition);
    }

    /**
     * Lets people delete their account. The account waits $graceDays before
     * it goes; signing in again cancels. $using deletes the user for good.
     */
    public function deleteAccount(bool $condition = true, ?int $graceDays = null, ?Closure $using = null): static
    {
        $this->set('profile.delete_account.enabled', $condition);

        if ($graceDays !== null) {
            $this->set('profile.delete_account.grace_days', $graceDays);
        }

        return $using === null ? $this : $this->set('profile.delete_account.using', $using);
    }

    // Security -----------------------------------------------------------------

    /**
     * Sensitive actions ask for the password again after this many minutes.
     */
    public function passwordConfirmation(int $minutes = 120): static
    {
        return $this->set('security.password_confirmation_minutes', $minutes);
    }

    /**
     * "Don't ask for the code on this device for N days". false turns it off.
     */
    public function trustedDevices(int|bool $days = 30): static
    {
        return $this->set('security.trusted_devices_days', $days === true ? 30 : (int) $days);
    }

    public function sessionIdleDays(int $days): static
    {
        return $this->set('security.session_idle_days', $days);
    }

    /**
     * Adds codes by SMS or WhatsApp to the panel's two-step verification.
     * Needs sendSmsUsing() and/or sendWhatsAppUsing().
     */
    public function smsAuthentication(bool $condition = true): static
    {
        return $this->set('security.sms_authentication', $condition);
    }

    /**
     * The rule for a new password, e.g. Password::min(12)->letters()->uncompromised().
     */
    public function passwordRule(mixed $rule): static
    {
        return $this->set('security.password_rule', $rule);
    }

    /**
     * The "Passkeys" row (needs spatie/laravel-passkeys and HasPasskeys on the user).
     */
    public function passkeys(bool $condition = true): static
    {
        return $this->set('security.passkeys', $condition);
    }

    /**
     * @param  Closure(string $phone, string $message): void  $sender
     */
    public function sendSmsUsing(Closure $sender): static
    {
        return $this->set('senders.sms', $sender);
    }

    /**
     * @param  Closure(string $phone, string $message): void  $sender
     */
    public function sendWhatsAppUsing(Closure $sender): static
    {
        return $this->set('senders.whatsapp', $sender);
    }

    // Login --------------------------------------------------------------------

    /**
     * The e-mail first: the password shows after "Sign in". Uses the plugin's
     * login page when the panel has Filament's own.
     */
    public function emailFirstLogin(bool $condition = true): static
    {
        return $this->set('login.email_first', $condition);
    }

    /**
     * "Sign in with a code": six digits by e-mail instead of the password. A
     * person with two-step verification still answers the challenge after it.
     */
    public function loginWithCode(bool $condition = true, ?int $minutes = null, ?int $resendSeconds = null, ?int $attempts = null): static
    {
        $this->set('login.code.enabled', $condition);

        foreach (['minutes' => $minutes, 'resend_seconds' => $resendSeconds, 'attempts' => $attempts] as $key => $value) {
            if ($value !== null) {
                $this->set("login.code.{$key}", $value);
            }
        }

        return $this;
    }

    /**
     * Signing in with the providers of connectedAccounts() (Google, Microsoft...).
     * $byEmail finds the account by the e-mail the provider gives, without
     * connecting it first (it never creates one). $skipTwoFactor leaves the
     * second step to the provider, which does its own.
     */
    public function providerSignIn(bool $byEmail = true, bool $skipTwoFactor = true): static
    {
        $this->set('login.providers.by_email', $byEmail);

        return $this->set('login.providers.skip_two_factor', $skipTwoFactor);
    }

    // Notifications ------------------------------------------------------------

    /**
     * The events people choose channels for, as NotificationEvent objects.
     *
     * @param  array<NotificationEvent>|Closure  $events
     */
    public function notificationEvents(array|Closure $events): static
    {
        return $this->set('notifications.events', $events);
    }

    /**
     * @param  array<int, string>  $channels  database, mail, sms, whatsapp
     */
    public function notificationChannels(array $channels): static
    {
        return $this->set('notifications.channels', $channels);
    }

    public function digest(bool $condition = true): static
    {
        return $this->set('notifications.digest', $condition);
    }

    public function quietHours(bool $condition = true): static
    {
        return $this->set('notifications.quiet_hours', $condition);
    }

    public function inboxUrl(string|Closure|null $url): static
    {
        return $this->set('notifications.inbox_url', $url);
    }

    // Preferences --------------------------------------------------------------

    /**
     * @param  array<string, string>  $locales  ['pt' => 'Português', 'en' => 'English']
     */
    public function locales(array $locales): static
    {
        return $this->set('preferences.locales', $locales);
    }

    /**
     * @param  array<int, string>|null  $timezones  null = every timezone
     */
    public function timezones(?array $timezones): static
    {
        return $this->set('preferences.timezones', $timezones);
    }

    /**
     * Pages people may open first after signing in: [url => label].
     *
     * @param  array<string, string>|Closure|null  $pages
     */
    public function landingPages(array|Closure|null $pages): static
    {
        return $this->set('preferences.landing_pages', $pages);
    }

    public function accessibility(bool $condition = true): static
    {
        return $this->set('preferences.accessibility', $condition);
    }

    /**
     * Apply the person's language, timezone and formats on every request.
     */
    public function applyPreferences(bool $condition = true): static
    {
        return $this->set('preferences.apply', $condition);
    }

    // API keys -----------------------------------------------------------------

    /**
     * What a key can be given, per resource. Each gives the abilities
     * "{resource}:read" and "{resource}:write".
     *
     * @param  array<string, string|array{label: string, description?: string}>  $resources
     */
    public function apiResources(array $resources): static
    {
        return $this->set('api_keys.resources', $resources);
    }

    public function apiKeyPrefix(?string $prefix): static
    {
        return $this->set('api_keys.prefix', $prefix);
    }

    public function apiBaseUrl(?string $url, ?string $docsUrl = null): static
    {
        $this->set('api_keys.base_url', $url);

        return $docsUrl === null ? $this : $this->set('api_keys.docs_url', $docsUrl);
    }

    public function apiKeyLimit(int $limit): static
    {
        return $this->set('api_keys.limit', $limit);
    }

    public function apiKeyExpiry(int $defaultDays = 90, int $warningDays = 14, bool $allowWithoutExpiry = false): static
    {
        $this->set('api_keys.default_days', $defaultDays);
        $this->set('api_keys.warning_days', $warningDays);

        return $this->set('api_keys.allow_without_expiry', $allowWithoutExpiry);
    }

    /**
     * A key unused for this many days is revoked by account:prune. 0 keeps it.
     */
    public function revokeUnusedKeysAfter(int $days): static
    {
        return $this->set('api_keys.unused_revoke_days', $days);
    }

    public function apiKeyIpRestriction(bool $condition = true): static
    {
        return $this->set('api_keys.ip_restriction', $condition);
    }

    /**
     * The most a key of this person may get: Closure(Model $user): array<resource, 'read'|'write'>.
     */
    public function maxApiPermissionsUsing(Closure $callback): static
    {
        return $this->set('api_keys.max_permissions', $callback);
    }

    // Webhooks -----------------------------------------------------------------

    /**
     * @param  array<string, array<string, string>>  $events  ['Sales' => ['sale.created' => 'A sale is created']]
     */
    public function webhookEvents(array $events): static
    {
        return $this->set('webhooks.events', $events);
    }

    /**
     * The headers' prefix: "Store" sends Store-Event, Store-Delivery and Store-Signature.
     */
    public function webhookHeaders(string $prefix): static
    {
        return $this->set('webhooks.header_prefix', $prefix);
    }

    public function webhookRetries(int $retries = 8, int $pauseAfter = 15): static
    {
        $this->set('webhooks.retries', $retries);

        return $this->set('webhooks.pause_after', $pauseAfter);
    }

    public function webhookTimeout(int $seconds): static
    {
        return $this->set('webhooks.timeout', $seconds);
    }

    /**
     * @param  array<int, string>  $ips
     */
    public function webhookSourceIps(array $ips): static
    {
        return $this->set('webhooks.source_ips', $ips);
    }

    public function webhookDocsUrl(?string $url): static
    {
        return $this->set('webhooks.docs_url', $url);
    }

    /**
     * Closure(Model $user, string $event): bool, e.g. the person's permissions.
     */
    public function canReceiveWebhookUsing(Closure $callback): static
    {
        return $this->set('webhooks.can_receive', $callback);
    }

    public function webhookQueue(?string $queue): static
    {
        return $this->set('webhooks.queue', $queue);
    }

    // MCP ----------------------------------------------------------------------

    /**
     * Closure(Model $user): array{read: int, write: int}
     */
    public function mcpTools(Closure $callback): static
    {
        return $this->set('mcp.tools', $callback);
    }

    /**
     * The assistants the person authorised, and how to revoke one.
     *
     * @param  Closure(Model $user): iterable<McpAuthorization>  $list
     * @param  Closure(Model $user, string $id): void|null  $revoke
     */
    public function mcpAuthorizations(Closure $list, ?Closure $revoke = null): static
    {
        $this->set('mcp.authorizations', $list);

        return $revoke === null ? $this : $this->set('mcp.revoke', $revoke);
    }

    // Activity -----------------------------------------------------------------

    public function activityRetentionDays(int $days): static
    {
        return $this->set('activity.retention_days', $days);
    }

    public function activityPerPage(int $perPage): static
    {
        return $this->set('activity.per_page', $perPage);
    }

    /**
     * Closure(string $ip): ?string returning "City, Country".
     */
    public function locateIpUsing(Closure $callback): static
    {
        return $this->set('activity.locate_ip', $callback);
    }

    public function failedLoginsAlert(int $attempts): static
    {
        return $this->set('activity.failed_logins_alert', $attempts);
    }

    // Panel --------------------------------------------------------------------

    public function register(Panel $panel): void
    {
        $this->applyOptions();

        $panel->pages([AccountCluster::class, ...array_values(static::PAGES)]);

        // Filament's own login gets trusted devices, the e-mail first and the
        // code; a custom login extends Login or adds the TrustsDevices trait.
        if ($panel->getLoginRouteAction() === BaseLogin::class && (TrustedDevices::enabled() || Login::emailFirst() || LoginCodes::enabled())) {
            $panel->login(Login::class);
        }

        $panel->authMiddleware([TrackDevice::class, ApplyPreferences::class], isPersistent: true);

        if (config('account.user_menu.replace_profile', true)) {
            $panel->userMenuItems(['profile' => fn (Action $action): Action => UserMenu::profileItem($action)]);
        }

        $panel->userMenuItems(UserMenu::shortcuts());

        if (class_exists(Socialite::class) && config('account.profile.connected_accounts', []) !== []) {
            $panel->routes(function (): void {
                Route::get('account/oauth/{provider}', [ConnectedAccountController::class, 'redirect'])->name('account.oauth');
                Route::get('account/oauth/{provider}/callback', [ConnectedAccountController::class, 'callback'])->name('account.oauth.callback');
            });

            $panel->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, fn (): View => view('filament-account::auth.connected-accounts'));
        }

        $panel->renderHook(PanelsRenderHook::HEAD_END, fn (): HtmlString => $this->renderHead());
        $panel->renderHook(PanelsRenderHook::BODY_START, fn (): HtmlString => $this->renderSidebarGuard($panel), scopes: array_values(static::PAGES));
    }

    public function boot(Panel $panel): void
    {
        $this->applyOptions();

        if (config('account.security.sms_authentication') && (Account::canSend('sms') || Account::canSend('whatsapp'))) {
            $providers = $panel->getMultiFactorAuthenticationProviders();

            if (! array_key_exists(SmsAuthentication::ID, $providers)) {
                TrustedDevices::setProviders($panel, [...array_values($providers), SmsAuthentication::make()]);
            }
        }
    }

    /**
     * Writes the plugin's options over config/account.php.
     */
    protected function applyOptions(): void
    {
        Account::resetOptions();

        foreach ($this->options as $key => $value) {
            Account::setOption($key, $value);
        }
    }

    /**
     * Filament before 5.12 reads the collapsed sidebar groups from a value
     * that only the main sidebar fills in, so on a panel without navigation
     * the account sub-navigation throws in the console. Starts it empty.
     */
    protected function renderSidebarGuard(Panel $panel): HtmlString
    {
        if ($panel->hasNavigation()) {
            return new HtmlString('');
        }

        return new HtmlString(<<<'HTML'
            <script>
                (() => {
                    try {
                        const saved = localStorage.getItem('collapsedGroups')
                        if (saved === null || saved === 'null') localStorage.setItem('collapsedGroups', '[]')
                    } catch (e) {}
                    const store = window.Alpine?.store?.('sidebar')
                    if (store && store.collapsedGroups == null) store.collapsedGroups = []
                })()
            </script>
            HTML);
    }

    protected function renderHead(): HtmlString
    {
        $href = FilamentAsset::getStyleHref('filament-account', AccountServiceProvider::PACKAGE);

        return new HtmlString('<link rel="stylesheet" href="'.e($href).'" data-navigate-track />'.ApplyPreferences::headScript());
    }
}
