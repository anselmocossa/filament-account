# Changelog

All notable changes to `anselmocossa/filament-account` are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [1.2.0] - 2026-12-10

### Added

- A login page can sign in with something else than the e-mail (a student number, for one): override
  `identifierReady()`, `emailForSignIn()` and `identifierMissingMessage()`. The password works with it too.

### Fixed

- "Sign in with a code" sends the code to the account's e-mail, not to what was typed in the field.
- When the e-mail with the code fails, the login page says the code could not be sent and the error goes to
  the log. Before, the mail server's own message was shown to the visitor. The reasons a code is refused are
  now a `LoginCodeException`.

## [1.1.0] - 2026-12-10

### Added

- A sign-in page, ported from the TED products' login and turned on from the plugin object; every option is off by
  default, so a panel that does not call them keeps the 1.0 login.
- `emailFirstLogin()`: the page asks for the e-mail first and shows the password after "Sign in".
- `loginWithCode()`: "Sign in with a code" sends six digits by e-mail (10 minutes, a minute between codes, five
  attempts; all three can be changed). Only the hash of the code is kept and the page answers the same whether the
  e-mail has an account or not. The code replaces the password, never the second step: a person with two-step
  verification answers the same challenge as after the password, unless the device is trusted. New table
  `account_login_codes`: run `php artisan migrate`.
- `providerSignIn()`: "Sign in with Google" or "Microsoft" finds the account by the provider's e-mail, without
  connecting it first, and never creates one; the second step is left to the provider, which does its own.
- The provider buttons show the Google and Microsoft logos and the "or" in a circle on a line, and hide while the
  second step is on screen.
- `account:prune` removes the sign-in codes older than a day.

### Changed

- A custom login page gets the sign-in options by extending `Filament\Account\Auth\Pages\Login`; the
  `TrustsDevices` trait still gives the trusted devices only.

Run `php artisan filament:assets` after updating: the stylesheet changed.

## [1.0.3] - 2026-12-04

### Fixed

- Several panels with the plugin in the same process (tests, queue workers): a panel no longer keeps the options
  of the panel booted before it, such as its `profileFields()`. Each panel puts back the values the previous one
  replaced before applying its own.

## [1.0.2] - 2026-12-04

### Fixed

- `php artisan config:cache` (and `optimize`) failed as soon as an option held a closure, a form component or a rule
  (`profileFields()`, `sendSmsUsing()`, `passwordRule()`...). Those options now stay out of the config and are kept
  for the request; the cacheable ones are still written to `config('account')`. To change an option at run time use
  `Account::setOption($key, $value)`.

## [1.0.1] - 2026-12-04

### Fixed

- Apps whose users have UUID or ULID keys: the account tables take the key type of `users.id` when the migration
  runs, instead of integer columns that refused every insert. The new `account.user_key_type` option (`int`, `uuid`
  or `ulid`) forces one.

## [1.0.0] - 2026-12-02

First release.

### Added

- An account area of eight pages with one layout (menu, page, summary), in place of the panel's profile page.
  The user menu shows "My account" and shortcuts to Security and Notifications.
- Profile: photo, name, extra fields from `profileFields()`, e-mails and phones verified by code, connected accounts
  (Socialite), a copy of the data as a ZIP and account deletion with a grace period that signing in cancels.
- Security: a check-up of five recommendations, the password with a strength meter, two-step verification by app
  (with recovery codes), e-mail, SMS or WhatsApp, trusted devices, every device with an open session, ending one
  or all of them, and the identity confirmation before sensitive changes.
- Notifications: the channel of each alert declared with `NotificationEvent`, `Account::channelsFor()` for a
  notification's `via()`, SMS and WhatsApp channels, a daily or weekly digest, "Do not disturb" hours and a test
  alert. Security alerts are always on.
- Preferences: language, timezone, date, number and time formats, the first page after signing in, mode, theme
  (with `anselmocossa/filament-theme-grafite`) and accessibility, applied on every request.
- API keys on Sanctum: a permission per resource capped by `maxApiPermissionsUsing()`, expiry with a warning, an IP
  allow-list, renewal, revocation of unused keys and the curl example.
- Webhooks: signed deliveries with retries and a growing wait, a pause after failures in a row, a test send, the
  delivery log and a resend. Only HTTPS to public addresses, with the connection pinned to the checked address.
- MCP server page: the address, one-click setup for Claude, ChatGPT, Cursor, VS Code, Codex and Gemini CLI, a
  manual setup and the assistants the person authorised.
- Activity: sign-ins, failures and account changes for 90 days, grouped by day, with search, filters, a CSV export
  and "It was me" / "It was not me". Pages that save on every change log one line per visit.
- `account:prune`, `account:warn-expiring-keys` and `account:send-digests`.
- English, Portuguese and European Portuguese translations.
