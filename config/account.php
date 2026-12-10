<?php

/**
 * Defaults for anselmocossa/filament-account. Every key here can also be set
 * on the plugin object (AccountPlugin::make()->...), which wins over this file.
 */
return [

    /*
     * The URL segment of the account area: /{panel}/{slug}/profile...
     */
    'slug' => 'account',

    /*
     * The user model, when it is not the guard's provider model.
     */
    'user_model' => null,

    /*
     * The key of the users in the account tables: 'int', 'uuid' or 'ulid'.
     * Null reads the type of users.id when the migration runs.
     */
    'user_key_type' => null,

    'user_menu' => [
        // Replace the panel's "Profile" item with "My account".
        'replace_profile' => true,
        // Shortcuts under the name: Security (n of 5) and Notifications (n unread).
        'security' => true,
        'notifications' => true,
    ],

    'pages' => [
        'profile' => true,
        'security' => true,
        'notifications' => true,
        'preferences' => true,
        'api_keys' => true,
        'webhooks' => true,
        'mcp' => false,
        'activity' => true,
    ],

    'profile' => [
        'avatar' => [
            'enabled' => true,
            'disk' => 'public',
            'directory' => 'account/avatars',
            'max_kb' => 2048,
        ],
        // A Closure returning extra Filament form components, saved on the
        // user when the column exists, otherwise in the account settings.
        'fields' => null,
        'contacts' => [
            'emails' => true,
            'phones' => true,
            'max' => 5,
            'code_minutes' => 10,
            'resend_seconds' => 60,
            // Country codes for the phone field, e.g. ['MZ' => '+258', 'ZA' => '+27'].
            // null: the number is typed with its own "+".
            'countries' => null,
        ],
        // Socialite drivers, e.g. ['google', 'microsoft']. Needs laravel/socialite.
        'connected_accounts' => [],
        'data_export' => true,
        'delete_account' => [
            'enabled' => false,
            'grace_days' => 30,
            // A Closure(Model $user): void that deletes the user for good.
            'using' => null,
        ],
    ],

    'login' => [
        // The e-mail first: the password shows after "Sign in".
        'email_first' => false,
        // "Sign in with a code": six digits by e-mail instead of the password.
        'code' => [
            'enabled' => false,
            'minutes' => 10,
            'resend_seconds' => 60,
            'attempts' => 5,
        ],
        // Signing in with a connected provider (Google, Microsoft...).
        'providers' => [
            // Find the account by the provider's e-mail, without connecting it first.
            'by_email' => false,
            // Leave the second step to the provider, which does its own.
            'skip_two_factor' => false,
        ],
    ],

    'security' => [
        // Sensitive actions ask for the password again after this many minutes.
        'password_confirmation_minutes' => 120,
        // "Do not ask for the code on this device for N days". 0 turns it off.
        'trusted_devices_days' => 30,
        // A session unused for this many days is flagged (and closed by account:prune).
        'session_idle_days' => 30,
        // Adds the SMS / WhatsApp provider to the panel's multi-factor authentication.
        'sms_authentication' => false,
        // A password rule, e.g. Password::min(12)->letters()->numbers()->uncompromised().
        'password_rule' => null,
        // "Passkeys" row, when spatie/laravel-passkeys is installed and the user has HasPasskeys.
        'passkeys' => true,
    ],

    /*
     * How codes and alerts reach a phone: Closure(string $phone, string $message): void.
     * Without a sender, phones cannot be verified through that channel.
     */
    'senders' => [
        'sms' => null,
        'whatsapp' => null,
    ],

    'notifications' => [
        'channels' => ['database', 'mail', 'sms', 'whatsapp'],
        // NotificationEvent::make('sales.voided')->... registered by the app.
        'events' => [],
        'digest' => true,
        'quiet_hours' => true,
        // The inbox page, when not filament-notifications-history.
        'inbox_url' => null,
    ],

    'preferences' => [
        'locales' => [
            'en' => 'English',
            'pt' => 'Português',
        ],
        // null = every PHP timezone; or a list of identifiers.
        'timezones' => null,
        // null = last page, dashboard; or [url => label].
        'landing_pages' => null,
        'accessibility' => true,
        // Apply the person's language, timezone and formats on every request.
        'apply' => true,
    ],

    'api_keys' => [
        // ['products' => ['label' => 'Products', 'description' => 'catalogue, prices']]
        'resources' => [],
        'prefix' => null,
        'base_url' => null,
        'docs_url' => null,
        'limit' => 10,
        'default_days' => 90,
        'warning_days' => 14,
        'unused_revoke_days' => 90,
        'allow_without_expiry' => false,
        'ip_restriction' => true,
        // Closure(Model $user): array<string, 'read'|'write'> capping what a key can get.
        'max_permissions' => null,
    ],

    'webhooks' => [
        // ['Sales' => ['sale.created' => 'A sale is created', ...], ...]
        'events' => [],
        // Headers: {prefix}-Event, {prefix}-Delivery, {prefix}-Signature.
        'header_prefix' => 'Webhook',
        'retries' => 8,
        'pause_after' => 15,
        'timeout' => 10,
        'source_ips' => [],
        'docs_url' => null,
        // Closure(Model $user, string $event): bool.
        'can_receive' => null,
        'queue' => null,
        'limit' => 10,
    ],

    'mcp' => [
        'url' => null,
        'name' => null,
        'docs_url' => null,
        // Closure(Model $user): array{read: int, write: int}.
        'tools' => null,
        // Closure(Model $user): iterable of McpAuthorization.
        'authorizations' => null,
        // Closure(Model $user, string $id): void.
        'revoke' => null,
    ],

    'activity' => [
        'retention_days' => 90,
        'per_page' => 25,
        // Closure(string $ip): ?string, e.g. "Maputo, Mozambique".
        'locate_ip' => null,
        'failed_logins_alert' => 3,
    ],
];
