<?php

namespace Filament\Account\Webhooks;

use Filament\Account\Account;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * What goes over the wire: the JSON body, the signed headers and the POST.
 */
class WebhookSender
{
    public static function newSecret(): string
    {
        return 'whsec_'.Str::random(32);
    }

    /**
     * "{prefix}-Signature" and its siblings.
     */
    public static function header(string $name): string
    {
        return rtrim((string) Account::option('webhooks.header_prefix', 'Webhook'), '-').'-'.$name;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function envelope(string $event, array $data): array
    {
        return [
            'event' => $event,
            'created_at' => now()->toIso8601String(),
            'data' => $data,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function body(array $payload): string
    {
        return (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * "t=<timestamp>,v1=<hmac sha256 hex of "timestamp.body">".
     */
    public static function signature(string $secret, int $timestamp, string $body): string
    {
        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    /**
     * @return array<string, string>
     */
    public static function headers(string $secret, string $event, string $uuid, string $body, int $timestamp): array
    {
        return [
            static::header('Event') => $event,
            static::header('Delivery') => $uuid,
            static::header('Signature') => static::signature($secret, $timestamp, $body),
        ];
    }

    /**
     * Sends one signed POST. Never throws: a network failure is a result
     * without a status.
     *
     * @param  array<string, mixed>  $payload
     * @return array{status: ?int, body: ?string, ms: int, ok: bool}
     */
    public static function send(string $url, string $secret, string $event, string $uuid, array $payload, ?int $timestamp = null): array
    {
        $body = static::body($payload);
        $started = hrtime(true);
        $options = [];

        if (! WebhookUrl::allowsLocal()) {
            $address = WebhookUrl::publicAddress($url);

            if ($address === null) {
                return ['status' => null, 'body' => __('filament-account::webhooks.blocked_address'), 'ms' => 0, 'ok' => false];
            }

            if (defined('CURLOPT_RESOLVE')) {
                $host = trim((string) parse_url($url, PHP_URL_HOST), '[]');
                $port = parse_url($url, PHP_URL_PORT) ?: (parse_url($url, PHP_URL_SCHEME) === 'http' ? 80 : 443);
                $options['curl'] = [CURLOPT_RESOLVE => ["{$host}:{$port}:".(str_contains($address, ':') ? "[{$address}]" : $address)]];
            }
        }

        try {
            $response = Http::timeout(max(1, (int) Account::option('webhooks.timeout', 10)))
                ->withOptions($options)
                ->withoutRedirecting()
                ->acceptJson()
                ->withUserAgent(Str::slug(Account::brand()).'-webhooks')
                ->withHeaders(static::headers($secret, $event, $uuid, $body, $timestamp ?? now()->getTimestamp()))
                ->withBody($body, 'application/json')
                ->post($url);

            return [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 2000, ''),
                'ms' => (int) round((hrtime(true) - $started) / 1_000_000),
                'ok' => $response->successful(),
            ];
        } catch (Throwable $exception) {
            return [
                'status' => null,
                'body' => Str::limit($exception->getMessage(), 500, ''),
                'ms' => (int) round((hrtime(true) - $started) / 1_000_000),
                'ok' => false,
            ];
        }
    }
}
