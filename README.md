# Account for Filament

[![Latest Version on Packagist](https://img.shields.io/packagist/v/anselmocossa/filament-account.svg?style=flat-square)](https://packagist.org/packages/anselmocossa/filament-account)
[![Total Downloads](https://img.shields.io/packagist/dt/anselmocossa/filament-account.svg?style=flat-square)](https://packagist.org/packages/anselmocossa/filament-account)
[![License](https://img.shields.io/packagist/l/anselmocossa/filament-account.svg?style=flat-square)](LICENSE.md)

<img src="https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/plugin-cover.jpg" alt="Filament Account: profile, sign-in security and activity" class="filament-hidden">

A complete "My account" area for Filament v5 panels. It replaces the panel's profile page with eight pages that
share one layout: a menu on the left, the work in the middle and a summary on the right.

- **Profile**: photo, name and your own extra fields, e-mails and phones verified by code, connected accounts,
  a copy of your data and account deletion with a grace period.
- **Security**: a check-up of five recommendations, the password, two-step verification by app, e-mail, SMS or
  WhatsApp, recovery codes, trusted devices and every device with an open session.
- **Notifications**: the channel of each alert (in the app, e-mail, SMS, WhatsApp), a daily or weekly digest and
  "Do not disturb" hours. Security alerts are always on.
- **Preferences**: language, timezone, date, number and time formats, the first page after signing in, light or
  dark mode, the theme and accessibility.
- **API keys**: Sanctum keys with a permission per resource, capped by the person's role, an expiry, an IP
  allow-list and a warning before they expire.
- **Webhooks**: signed deliveries with retries, a pause after repeated failures, a test send and the log of each
  delivery.
- **MCP server**: the address of your MCP server and one-click setup for Claude, ChatGPT, Cursor, VS Code, Codex
  and Gemini CLI.
- **Activity**: what happened with the account in the last 90 days, with "It was me" / "It was not me" and a CSV
  export.

And, when you turn them on, a **sign-in page** that asks for the e-mail first, signs in with a six-digit code by
e-mail instead of the password (the second step still applies) and with Google or Microsoft in one click.

Everything is configured from `AccountPlugin::make()`. The plugin uses Filament's own two-step verification,
Sanctum's tokens and Laravel's notifications: it adds tables of its own and no column to `users`.

## Screenshots

![Profile](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/profile.png)
*Profile: personal details, verified contacts and, on the right, the account and its protection.*

![Security](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/security.png)
*Security: the check-up, the ways to sign in, two-step verification and the devices. Recent activity on the right.*

![Notifications](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/notifications.png)
*Notifications: the channels, then the channel of each alert, grouped as the application declares them.*

![Preferences](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/preferences.png)
*Preferences: saved as you click, with a preview of the formats on the right.*

![API keys](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/api-keys.png)
*API keys: the permissions, the last use and the expiry of each key, and how to call the API.*

![Webhooks](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/webhooks.png)
*Webhooks: the events the application offers and how to check the signature.*

![MCP server](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/mcp.png)
*MCP server: the address and one-click setup for the assistants that support it.*

![Activity](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/activity.png)
*Activity: grouped by day, searchable, with the last 24 hours and the places you signed in from.*

![Dark mode](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/security-dark.png)
*Dark mode.*

<img src="https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/security-phone.png" alt="On a phone" width="320">

*On a phone the menu becomes a select at the top and the summary goes under the page.*

## Requirements

- PHP 8.2+, Laravel 11, 12 or 13, Filament 5.
- For API keys: `laravel/sanctum` with the `expires_at` column on `personal_access_tokens` (Sanctum 3 and later;
  an app that started on Sanctum 2 adds it with a migration).

## Installation

```bash
composer require anselmocossa/filament-account
php artisan migrate
php artisan filament:assets
```

The migrations run from the package: there is nothing to publish.

Add the interface and the trait to the user model:

```php
use Filament\Account\Concerns\InteractsWithAccount;
use Filament\Account\Contracts\HasAccount;

class User extends Authenticatable implements FilamentUser, HasAccount
{
    use InteractsWithAccount;
}
```

`HasAccount` extends Filament's `HasAppAuthentication`, `HasAppAuthenticationRecovery`, `HasEmailAuthentication`
and `HasAvatar`, and `InteractsWithAccount` keeps their data in the account tables.

Register the plugin and Filament's two-step verification in the panel provider:

```php
use Filament\Account\AccountPlugin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;

$panel
    ->multiFactorAuthentication([
        AppAuthentication::make()->recoverable(),
        EmailAuthentication::make(),
    ])
    ->plugin(AccountPlugin::make());
```

The panel's "Profile" item in the user menu becomes "My account", with shortcuts to Security and Notifications.
You do not need `->profile()`.

### A custom login page

The plugin swaps Filament's login page for its own, which offers "Don't ask for the code on this device" and the
sign-in options below. If the panel has its own login page, extend the plugin's:

```php
use Filament\Account\Auth\Pages\Login as AccountLogin;

class Login extends AccountLogin
{
    // your changes
}
```

A login page that has to extend another class can add the `Filament\Account\Auth\Concerns\TrustsDevices` trait
instead: it gets the trusted devices, not the sign-in options.

To sign in with something else than the e-mail, such as a student number, override three methods and give the
field your own `getEmailFormComponent()` without the e-mail rule. The code always goes to the account's e-mail, and
the password works with the number too.

```php
protected function identifierReady(mixed $typed): bool
{
    return parent::identifierReady($typed) || $this->looksLikeStudentNumber($typed);
}

protected function emailForSignIn(string $typed): string
{
    return $this->looksLikeStudentNumber($typed)
        ? mb_strtolower((string) Student::firstWhere('number', $typed)?->user?->email)
        : parent::emailForSignIn($typed);
}

protected function identifierMissingMessage(): string
{
    return 'Type the e-mail or the student number.';
}
```

### Sign-in

Three options change the login page. They are off by default: a panel that does not call them keeps Filament's
login, with trusted devices.

```php
AccountPlugin::make()
    ->emailFirstLogin()
    ->loginWithCode()
    ->connectedAccounts(['google', 'microsoft'])
    ->providerSignIn();
```

![Sign-in](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/login.png)
*The e-mail first, "Sign in with a code" beside "Sign in", and the providers under the "or".*

- `emailFirstLogin()`: the page asks for the e-mail; the password shows after "Sign in".
- `loginWithCode()`: "Sign in with a code" sends six digits to the e-mail, valid for 10 minutes, with a minute
  between codes and five attempts (`loginWithCode(minutes: 10, resendSeconds: 60, attempts: 5)`). Only the hash of
  the code is kept, and the page gives the same answer whether the e-mail has an account or not.
- `providerSignIn()`: the provider buttons find the account by the e-mail the provider gives, without connecting
  it first, and never create one.

![Sign in with a code](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/login-code.png)
*The code goes to the e-mail; "Use the password" goes back.*

**The second step.** The code replaces the password, never the second step: a person with two-step verification
answers it after the code, as after the password, unless the device is trusted. A provider is different: Google
and Microsoft 365 ask for their own second step, so `providerSignIn()` does not ask for another one. To keep the
1.0 rules (only connected accounts, refused for an account with two-step verification) call
`providerSignIn(byEmail: false, skipTwoFactor: false)` or leave it out.

![The second step after the code](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/login-second-step.png)
*After the code, the same challenge as after the password, with "Don't ask for the code on this device".*

The providers need `laravel/socialite` and their keys in `config/services.php`; Microsoft uses the `microsoft`
driver of `socialiteproviders/microsoft`. Google and Microsoft show their logo on the button.

![Sign-in in dark mode](https://raw.githubusercontent.com/anselmocossa/filament-account/main/art/login-dark.png)
*Dark mode.*

### Scheduled commands

```php
// routes/console.php
Schedule::command('account:prune')->daily();
Schedule::command('account:warn-expiring-keys')->daily();
Schedule::command('account:send-digests')->hourly();
```

- `account:prune` removes old activity, ended sessions, expired trusted devices, old webhook deliveries and old
  sign-in codes, and deletes the accounts whose grace period is over.
- `account:warn-expiring-keys` warns about keys that expire soon and revokes the unused ones.
- `account:send-digests` sends the daily and weekly digests at each person's hour.

Webhook deliveries and data exports are queued jobs: run a queue worker.

## Options

Every option has a default; call only what you want to change.

```php
AccountPlugin::make()
    // General
    ->slug('account')                                   // /{panel}/account/profile
    ->userMenu(replaceProfile: true, security: true, notifications: true)

    // Pages: true, false or a Closure
    ->profile()->security()->notifications()->preferences()
    ->apiKeys()->webhooks()->activity()
    ->mcp('https://example.com/mcp', name: 'Example', docsUrl: null)   // off until it has a URL

    // Profile
    ->avatar(true, disk: 'public', directory: 'avatars', maxKb: 2048)
    ->profileFields([TextInput::make('job_title')])     // saved on users if the column exists, else in the settings
    ->contacts(emails: true, phones: true, max: 5)
    ->phoneCountries(['MZ' => '+258', 'ZA' => '+27', 'PT' => '+351'])   // the first is the default
    ->connectedAccounts(['google', 'microsoft'])        // needs laravel/socialite
    ->dataExport(fn (User $user): array => ['orders.csv' => $csv])     // adds your files to the ZIP
    ->deleteAccount(true, graceDays: 14, using: fn (User $user) => $user->forceDelete())

    // Sign-in (off by default)
    ->emailFirstLogin()                                 // the password shows after "Sign in"
    ->loginWithCode(minutes: 10, resendSeconds: 60, attempts: 5)       // six digits by e-mail
    ->providerSignIn(byEmail: true, skipTwoFactor: true)               // with connectedAccounts()

    // Security
    ->passwordConfirmation(120)                         // minutes before sensitive actions ask again
    ->passwordRule(Password::min(12)->letters()->uncompromised())
    ->trustedDevices(30)                                // days; false turns it off
    ->sessionIdleDays(30)
    ->smsAuthentication()                               // codes by SMS or WhatsApp in the two-step verification
    ->sendSmsUsing(fn (string $phone, string $message) => Sms::send($phone, $message))
    ->sendWhatsAppUsing(fn (string $phone, string $message) => WhatsApp::send($phone, $message))
    ->passkeys()                                        // needs spatie/laravel-passkeys
    ->failedLoginsAlert(3)

    // Notifications
    ->notificationEvents([
        NotificationEvent::make('orders.created')
            ->label('A new order')
            ->description('Every order of the shop.')
            ->group('Shop')
            ->channels(['database', 'mail', 'sms'])
            ->default(['database', 'mail']),
    ])
    ->notificationChannels(['database', 'mail', 'sms', 'whatsapp'])
    ->digest()
    ->quietHours()
    ->inboxUrl(fn (): string => route('inbox'))

    // Preferences
    ->locales(['pt' => 'Português', 'en' => 'English'])
    ->timezones(['Africa/Maputo', 'Europe/Lisbon'])     // null: every timezone
    ->landingPages([url('/admin/orders') => 'Orders'])
    ->accessibility()
    ->applyPreferences()                                // language, timezone and formats on every request

    // API keys
    ->apiResources(['products' => 'Products', 'orders' => ['label' => 'Orders', 'description' => 'Sales and returns']])
    ->maxApiPermissionsUsing(fn (User $user): array => $user->isAdmin() ? [] : ['products' => 'read'])
    ->apiBaseUrl('https://example.com/api', docsUrl: 'https://example.com/docs')
    ->apiKeyPrefix('ex_')
    ->apiKeyLimit(10)
    ->apiKeyExpiry(defaultDays: 90, warningDays: 14, allowWithoutExpiry: false)
    ->revokeUnusedKeysAfter(90)
    ->apiKeyIpRestriction()

    // Webhooks
    ->webhookEvents(['Shop' => ['order.created' => 'An order is placed', 'order.paid' => 'An order is paid']])
    ->canReceiveWebhookUsing(fn (User $user, string $event): bool => $user->can('view orders'))
    ->webhookHeaders('Example')                         // Example-Event, Example-Delivery, Example-Signature
    ->webhookRetries(retries: 8, pauseAfter: 15)
    ->webhookTimeout(10)
    ->webhookSourceIps(['203.0.113.10'])
    ->webhookDocsUrl('https://example.com/docs/webhooks')
    ->webhookQueue('webhooks')

    // MCP server
    ->mcpTools(fn (User $user): array => ['read' => 41, 'write' => 38])
    ->mcpAuthorizations(fn (User $user): iterable => [...], revoke: fn (User $user, string $id) => ...)

    // Activity
    ->activityRetentionDays(90)
    ->activityPerPage(25)
    ->locateIpUsing(fn (string $ip): ?string => GeoIp::cityAndCountry($ip));
```

`php artisan vendor:publish --tag=filament-account-config` publishes `config/account.php` with the same options,
for values you prefer to keep out of the panel provider.

## Using it from your application

### Notifications that follow the person's choices

Declare the alert with `notificationEvents()` and ask the plugin for the channels in `via()`. It applies the
channel of that alert, the channels that are off and "Do not disturb":

```php
use Filament\Account\Account;

class OrderCreated extends Notification
{
    public function via(object $notifiable): array
    {
        return Account::channelsFor($notifiable, 'orders.created');
    }

    public function toSms(object $notifiable): string
    {
        return "New order {$this->order->number}.";
    }
}
```

`toSms()` and `toWhatsApp()` return the text; it goes to the person's primary phone through `sendSmsUsing()` or
`sendWhatsAppUsing()`.

### Webhooks

```php
Account::dispatchWebhook('order.created', ['id' => $order->id, 'total' => $order->total]);
```

Every active webhook that listens to the event, and whose owner may receive it, gets a POST with a JSON body
`{"event": ..., "created_at": ..., "data": {...}}` and the headers `Webhook-Event`, `Webhook-Delivery` and
`Webhook-Signature: t=<timestamp>,v1=<hmac>`. The HMAC is SHA-256 of `"<timestamp>.<body>"` with the webhook's
secret. A failed delivery is retried with a growing wait; after the set number of failures in a row the webhook
pauses and its owner is told.

Only HTTPS addresses that resolve to public IP addresses are accepted, and the connection goes to the address that
was checked.

### API keys

A key gets the Sanctum abilities `{resource}:read` and, for write, `{resource}:write`. Check them as usual:

```php
Route::middleware(['auth:sanctum', 'abilities:orders:read'])->get('/orders', ...);
```

Keys with an IP allow-list are refused from other addresses. The plugin records the last IP and use of each key.
Tokens your application makes itself are left alone.

### Activity

The plugin records sign-ins, failed sign-ins, sign-outs and every change made in the account area. Add your own
lines with:

```php
Account::log($user, 'orders.exported', ['count' => 120]);
```

A line shows the text of `filament-account::{group}.activity.{event}` when the translation exists.

## Works with

- [`anselmocossa/filament-theme-grafite`](https://github.com/anselmocossa/filament-theme-grafite): Preferences
  offers the themes the panel published.
- A notifications inbox: set its address with `inboxUrl()` and Notifications links to it. Filament's database
  notifications give the unread count.
- `spatie/laravel-permission` (and Filament Shield): the roles show on the profile; use them in
  `maxApiPermissionsUsing()` and `canReceiveWebhookUsing()`.

## A note for page authors

Filament renders a hidden action as a disabled button when a view echoes it directly. The account views wrap such
echoes in `@if ($this->someAction->isVisible())`; do the same if you publish and change the views.

## Translations

English, Portuguese (`pt`) and European Portuguese (`pt_PT`).

```bash
php artisan vendor:publish --tag=filament-account-translations
```

## Testing

```bash
composer test
```

## Changelog

See [CHANGELOG](CHANGELOG.md).

## Security

See [SECURITY](SECURITY.md) for how to report a vulnerability.

## License

The MIT License (MIT). See [LICENSE](LICENSE.md).
