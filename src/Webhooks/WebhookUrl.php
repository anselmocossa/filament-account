<?php

namespace Filament\Account\Webhooks;

/**
 * The addresses a webhook may call: HTTPS to a public server. Loopback
 * (http or https) only where the app runs locally or under tests.
 */
class WebhookUrl
{
    public static function allowsLocal(): bool
    {
        return app()->isLocal() || app()->runningUnitTests();
    }

    public static function valid(?string $url): bool
    {
        $parts = parse_url((string) $url);

        if (! is_array($parts) || blank($parts['host'] ?? null) || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower(trim((string) $parts['host'], '[]'));

        if (static::isLoopback($host)) {
            return static::allowsLocal();
        }

        if (($parts['scheme'] ?? null) !== 'https') {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return str_contains($host, '.');
    }

    /**
     * The public address the host resolves to right now, or null when it does
     * not resolve or any of its addresses is private or reserved. The POST goes
     * to that address (not the name again), which closes DNS rebinding.
     */
    public static function publicAddress(string $url): ?string
    {
        $host = strtolower(trim((string) parse_url($url, PHP_URL_HOST), '[]'));

        if ($host === '') {
            return null;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            $addresses = [$host];
        } else {
            $addresses = gethostbynamel($host) ?: [];

            foreach ((@dns_get_record($host, DNS_AAAA) ?: []) as $record) {
                if (filled($record['ipv6'] ?? null)) {
                    $addresses[] = $record['ipv6'];
                }
            }
        }

        if ($addresses === []) {
            return null;
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return null;
            }
        }

        return $addresses[0];
    }

    protected static function isLoopback(string $host): bool
    {
        return $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || $host === '::1'
            || str_starts_with($host, '127.');
    }

    /**
     * "/hooks/store?x=1" of an address, for the request line.
     */
    public static function path(string $url): string
    {
        $parts = parse_url($url);
        $path = ($parts['path'] ?? '') === '' ? '/' : $parts['path'];

        return $path.(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}
