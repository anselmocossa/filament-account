<?php

namespace Filament\Account\Support;

use Closure;
use Filament\Account\Account;
use Filament\Account\Models\Activity;
use Filament\Account\Models\ApiKey;
use Filament\Account\Models\ConnectedAccount;
use Filament\Account\Models\Contact;
use Filament\Account\Models\Device;
use Filament\Account\Models\Webhook;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * "Download a copy": a ZIP with what the account area keeps about the person,
 * plus the files the application adds (profile.data_export as a Closure).
 */
class DataExport
{
    public static function directory(): string
    {
        return storage_path('app/filament-account/exports');
    }

    /**
     * Builds the ZIP and returns its id (the name of the file without .zip).
     */
    public static function build(Model $user): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The zip extension is needed to export account data.');
        }

        $id = Str::lower(Str::random(40));
        $directory = static::directory();

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $zip = new ZipArchive;
        $zip->open("{$directory}/{$id}.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach (static::files($user) as $name => $contents) {
            $zip->addFromString($name, $contents);
        }

        $zip->close();

        return $id;
    }

    /**
     * @return array<string, string>
     */
    public static function files(Model $user): array
    {
        $owner = fn ($query) => $query->where('user_type', $user->getMorphClass())->where('user_id', $user->getKey());
        $settings = Account::settings($user);

        $files = [
            'profile.json' => static::json([
                'user' => collect($user->attributesToArray())->except(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])->all(),
                'profile' => $settings->profile,
                'preferences' => $settings->preferences,
                'notifications' => $settings->notifications,
            ]),
            'contacts.json' => static::json(Contact::query()->tap($owner)->get(['type', 'value', 'purposes', 'is_primary', 'verified_at', 'created_at'])->toArray()),
            'devices.csv' => static::csv(['device', 'ip', 'location', 'last_active_at', 'ended_at'], Device::query()->tap($owner)->latest()->get()->map(fn (Device $device): array => [
                $device->agent()->label(), $device->ip_address, $device->location, $device->last_active_at?->toIso8601String(), $device->ended_at?->toIso8601String(),
            ])->all()),
            'activity.csv' => static::csv(['date', 'event', 'description', 'ip', 'location', 'device'], Activity::query()->tap($owner)->latest('created_at')->get()->map(fn (Activity $activity): array => [
                $activity->created_at?->toIso8601String(), $activity->event, $activity->description(), $activity->ip_address, $activity->location, $activity->agent()->label(),
            ])->all()),
            'api-keys.json' => static::json(ApiKey::query()->tap($owner)->with('token')->get()->map(fn (ApiKey $key): array => [
                'name' => $key->token?->name, 'hint' => $key->hint, 'permissions' => $key->permissions, 'allowed_ips' => $key->allowed_ips,
                'created_at' => $key->created_at?->toIso8601String(), 'expires_at' => $key->token?->expires_at?->toIso8601String(), 'last_used_at' => $key->token?->last_used_at?->toIso8601String(),
            ])->all()),
            'webhooks.json' => static::json(Webhook::query()->tap($owner)->get(['url', 'description', 'events', 'is_active', 'created_at'])->toArray()),
            'connected-accounts.json' => static::json(ConnectedAccount::query()->tap($owner)->get(['provider', 'email', 'name', 'created_at'])->toArray()),
        ];

        $extra = Account::option('profile.data_export');

        if ($extra instanceof Closure) {
            foreach ((array) $extra($user) as $name => $contents) {
                $files[(string) $name] = is_string($contents) ? $contents : static::json($contents);
            }
        }

        return $files;
    }

    public static function path(string $id): ?string
    {
        if (! preg_match('/^[a-z0-9]{40}$/', $id)) {
            return null;
        }

        return static::directory()."/{$id}.zip";
    }

    public static function downloadName(): string
    {
        return Str::slug(Account::brand()).'-'.now()->format('Y-m-d').'.zip';
    }

    protected static function json(mixed $data): string
    {
        return (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, array<int, mixed>>  $rows
     */
    protected static function csv(array $header, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $header, escape: '\\');

        foreach ($rows as $row) {
            fputcsv($handle, $row, escape: '\\');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
