<?php

namespace Filament\Account\ApiKeys;

use Closure;
use Filament\Account\Account;
use Filament\Account\Models\ApiKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Creates, renews and revokes the keys of the account area, on top of
 * Sanctum's tokens. Pure logic: the page and the command call it.
 */
class ApiKeyManager
{
    public const LEVELS = ['none' => 0, 'read' => 1, 'write' => 2];

    /**
     * Whether keys can be made for this person: Sanctum is installed and the
     * user model has createToken().
     */
    public static function available(?Model $user): bool
    {
        return class_exists(Sanctum::class) && $user !== null && method_exists($user, 'createToken');
    }

    /**
     * The resources a key can reach: ['products' => ['label' => ..., 'description' => ...]].
     *
     * @return array<string, array{label: string, description: string}>
     */
    public static function resources(): array
    {
        $resources = [];

        foreach ((array) Account::option('api_keys.resources', []) as $key => $resource) {
            $resources[(string) $key] = [
                'label' => is_array($resource) ? (string) ($resource['label'] ?? Str::headline((string) $key)) : (string) $resource,
                'description' => is_array($resource) ? (string) ($resource['description'] ?? '') : '',
            ];
        }

        return $resources;
    }

    public static function prefix(): string
    {
        return (string) Account::option('api_keys.prefix', '');
    }

    public static function limit(): int
    {
        return max(1, (int) Account::option('api_keys.limit', 10));
    }

    /**
     * The highest level the person may give each resource, from the app's
     * Closure (usually the person's role). Without a Closure, no cap.
     *
     * @return array<string, 'none'|'read'|'write'>
     */
    public static function cap(Model $user): array
    {
        $max = Account::option('api_keys.max_permissions');
        $allowed = $max instanceof Closure ? (array) $max($user) : null;
        $cap = [];

        foreach (array_keys(static::resources()) as $resource) {
            $level = $allowed === null ? 'write' : (string) ($allowed[$resource] ?? 'none');
            $cap[$resource] = array_key_exists($level, static::LEVELS) ? $level : 'none';
        }

        return $cap;
    }

    /**
     * The chosen levels cut down to the cap, without the "none" ones.
     *
     * @param  array<string, string>  $chosen
     * @return array<string, 'read'|'write'>
     */
    public static function clamp(Model $user, array $chosen): array
    {
        $cap = static::cap($user);
        $permissions = [];

        foreach ($cap as $resource => $max) {
            $level = (string) ($chosen[$resource] ?? 'none');
            $level = (static::LEVELS[$level] ?? 0) > static::LEVELS[$max] ? $max : $level;

            if (in_array($level, ['read', 'write'], true)) {
                $permissions[$resource] = $level;
            }
        }

        return $permissions;
    }

    /**
     * Sanctum abilities: "products:read", and "products:write" for write.
     *
     * @param  array<string, string>  $permissions
     * @return array<int, string>
     */
    public static function abilities(array $permissions): array
    {
        if ($permissions === []) {
            return ['*'];
        }

        $abilities = [];

        foreach ($permissions as $resource => $level) {
            $abilities[] = "{$resource}:read";

            if ($level === 'write') {
                $abilities[] = "{$resource}:write";
            }
        }

        return $abilities;
    }

    /**
     * @return Builder<ApiKey>
     */
    public static function keysOf(Model $user)
    {
        return ApiKey::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->whereHas('token');
    }

    /**
     * Makes the key and returns it with its plain text, which exists only now.
     *
     * @param  array<string, string>  $permissions
     * @param  array<int, string>  $ips
     * @return array{0: ApiKey, 1: string}
     */
    public static function create(Model $user, string $name, ?Carbon $expiresAt, array $permissions, array $ips = []): array
    {
        $permissions = static::resources() === [] ? [] : static::clamp($user, $permissions);
        $previous = config('sanctum.token_prefix');

        config(['sanctum.token_prefix' => static::prefix()]);

        try {
            $token = $user->createToken($name, static::abilities($permissions), $expiresAt);
        } finally {
            config(['sanctum.token_prefix' => $previous]);
        }

        // Sanctum accepts the key with or without its "id|" front.
        $plain = Str::after($token->plainTextToken, '|');

        $key = ApiKey::query()->create([
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->getKey(),
            'token_id' => $token->accessToken->getKey(),
            'hint' => Str::substr($plain, -4),
            'permissions' => $permissions === [] ? null : $permissions,
            'allowed_ips' => $ips === [] ? null : array_values($ips),
        ]);

        return [$key, $plain];
    }

    public static function renew(ApiKey $key): Carbon
    {
        $expiresAt = now()->addDays(max(1, (int) Account::option('api_keys.default_days', 90)));

        $key->token?->forceFill(['expires_at' => $expiresAt])->save();
        $key->forceFill(['expiry_warned_at' => null])->save();

        return $expiresAt;
    }

    public static function revoke(ApiKey $key): void
    {
        $key->token?->delete();
        $key->delete();
    }

    /**
     * Splits "1.2.3.4, 10.0.0.0/8" into its entries.
     *
     * @return array<int, string>
     */
    public static function parseIps(?string $input): array
    {
        return collect(preg_split('/[\s,;]+/', (string) $input) ?: [])
            ->map(fn (string $ip): string => trim($ip))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Whether the entry is an IP address or a CIDR range.
     */
    public static function validIp(string $entry): bool
    {
        if (! str_contains($entry, '/')) {
            return filter_var($entry, FILTER_VALIDATE_IP) !== false;
        }

        [$address, $mask] = explode('/', $entry, 2);

        if (filter_var($address, FILTER_VALIDATE_IP) === false || ! ctype_digit($mask)) {
            return false;
        }

        return (int) $mask <= (str_contains($address, ':') ? 128 : 32);
    }

    /**
     * @param  array<int, string>  $allowed
     */
    public static function matchesIp(?string $ip, array $allowed): bool
    {
        return $ip !== null && $ip !== '' && IpUtils::checkIp($ip, $allowed);
    }
}
