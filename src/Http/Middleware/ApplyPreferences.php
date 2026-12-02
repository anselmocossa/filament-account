<?php

namespace Filament\Account\Http\Middleware;

use Closure;
use Filament\Account\Account;
use Filament\Account\Pages\Preferences;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Applies the person's language, timezone and formats on every request of the
 * panel, sends them to the page they chose after signing in, and (through
 * headScript) sets the accessibility choices before the page paints.
 */
class ApplyPreferences
{
    /**
     * The cookie the browser keeps its own timezone in (see headScript).
     */
    public const TIMEZONE_COOKIE = 'account_tz';

    /**
     * The formats already handed to Filament in this process, so a long-lived
     * worker does not pile up the same configuration on every request.
     */
    protected static ?string $configured = null;

    public function handle(Request $request, Closure $next): Response
    {
        if (! Account::option('preferences.apply', true) || ($user = Account::user()) === null) {
            return $next($request);
        }

        try {
            $preferences = Account::settings($user)->preferences ?? [];
        } catch (Throwable) {
            return $next($request);
        }

        $this->apply($request, $preferences);

        if (($redirect = $this->landing($request, $user, $preferences)) !== null) {
            return $redirect;
        }

        $response = $next($request);

        $this->rememberLastPage($request, $response, $user);

        return $response;
    }

    /**
     * @param  array<string, mixed>  $preferences
     */
    protected function apply(Request $request, array $preferences): void
    {
        $locale = $preferences['locale'] ?? null;

        if (is_string($locale) && array_key_exists($locale, (array) Account::option('preferences.locales', []))) {
            app()->setLocale($locale);

            if (extension_loaded('intl')) {
                Number::useLocale($locale);
            }
        }

        $timezone = $preferences['timezone'] ?? null;

        if (($preferences['auto_timezone'] ?? false) && ($device = $this->deviceTimezone($request)) !== null) {
            $timezone = $device;
        }

        if (is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true)) {
            FilamentTimezone::set($timezone);
        }

        $this->applyFormats($preferences);
    }

    /**
     * Dates, times and the first day of the week, in Filament's tables,
     * infolists and date pickers.
     *
     * @param  array<string, mixed>  $preferences
     */
    protected function applyFormats(array $preferences): void
    {
        $date = Preferences::DATE_FORMATS[$preferences['date_format'] ?? ''] ?? null;
        $clock = isset($preferences['time_format']) ? Preferences::timeFormatString((string) $preferences['time_format']) : null;
        $week = isset($preferences['week_start']) ? ($preferences['week_start'] === 'sunday' ? 0 : 1) : null;

        if ($date === null && $clock === null && $week === null) {
            return;
        }

        $date ??= 'd/m/Y';
        $clock ??= 'H:i';

        if (static::$configured === "{$date}|{$clock}|{$week}") {
            return;
        }

        static::$configured = "{$date}|{$clock}|{$week}";

        $format = function (object $target) use ($date, $clock): void {
            $target->defaultDateDisplayFormat($date);
            $target->defaultDateTimeDisplayFormat("{$date} {$clock}");
            $target->defaultTimeDisplayFormat($clock);
        };

        Table::configureUsing(fn (Table $table) => $format($table));
        Schema::configureUsing(fn (Schema $schema) => $format($schema));

        DateTimePicker::configureUsing(function (DateTimePicker $picker) use ($week, $date, $clock): void {
            if ($week !== null) {
                $picker->firstDayOfWeek($week);
            }

            $picker->defaultDateDisplayFormat($date)->defaultDateTimeDisplayFormat("{$date} {$clock}")->defaultTimeDisplayFormat($clock);
        });
    }

    /**
     * The timezone the browser reported in its cookie (it travels unencrypted,
     * so it is read from the header and checked against the real list).
     */
    protected function deviceTimezone(Request $request): ?string
    {
        if (preg_match('/(?:^|;\s*)'.self::TIMEZONE_COOKIE.'=([^;]+)/', (string) $request->header('Cookie'), $matches) !== 1) {
            return null;
        }

        $timezone = urldecode($matches[1]);

        return in_array($timezone, timezone_identifiers_list(), true) ? $timezone : null;
    }

    /**
     * The first visit of a session to the panel's home goes to the page the
     * person chose in "On sign-in" (a fixed page, or the last one they opened).
     *
     * @param  array<string, mixed>  $preferences
     */
    protected function landing(Request $request, Model $user, array $preferences): ?Response
    {
        $landing = $preferences['landing'] ?? 'last';

        if (! $this->isNavigation($request) || ! app()->bound('session') || session()->has('account.landed')) {
            return null;
        }

        $panel = Filament::getCurrentOrDefaultPanel();

        if ($panel === null || trim($request->path(), '/') !== trim($panel->getPath(), '/')) {
            return null;
        }

        session()->put('account.landed', true);

        $url = match (true) {
            $landing === 'dashboard' => null,
            $landing === 'last' => Cache::get($this->lastPageKey($user)),
            default => $landing,
        };

        if (! is_string($url) || $url === '' || ! $this->isLocal($request, $url) || rtrim($url, '/') === rtrim($request->url(), '/')) {
            return null;
        }

        return redirect()->to($url);
    }

    protected function rememberLastPage(Request $request, Response $response, Model $user): void
    {
        if (! $this->isNavigation($request) || $response->getStatusCode() !== 200) {
            return;
        }

        $panel = Filament::getCurrentOrDefaultPanel();

        if ($panel === null || trim($request->path(), '/') === trim($panel->getPath(), '/') || ! str_starts_with(trim($request->path(), '/'), trim($panel->getPath(), '/'))) {
            return;
        }

        try {
            Cache::forever($this->lastPageKey($user), $request->fullUrl());
        } catch (Throwable) {
            // The cache is a convenience here, never a reason to fail the page.
        }
    }

    protected function lastPageKey(Model $user): string
    {
        return 'account:last-page:'.$user->getMorphClass().':'.$user->getKey();
    }

    protected function isNavigation(Request $request): bool
    {
        return $request->isMethod('GET') && ! $request->expectsJson() && ! $request->hasHeader('X-Livewire') && ! $request->is('livewire*', 'livewire-*/*');
    }

    protected function isLocal(Request $request, string $url): bool
    {
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }

        return parse_url($url, PHP_URL_HOST) === $request->getHost();
    }

    /**
     * The classes on <html> for the accessibility choices, written in the head
     * so the page never paints without them, and the browser's timezone for
     * "match the device when I travel".
     */
    public static function headScript(): string
    {
        $user = Account::user();

        if ($user === null) {
            return '';
        }

        try {
            $preferences = (array) (Account::settings($user)->preferences ?? []);
        } catch (Throwable) {
            return '';
        }

        $script = '';

        if (Account::option('preferences.accessibility', true)) {
            $classes = collect(Preferences::ACCESSIBILITY)
                ->filter(fn (string $key): bool => (bool) ($preferences['accessibility'][$key] ?? false))
                ->map(fn (string $key): string => 'fi-account-'.str_replace('_', '-', $key))
                ->values()
                ->all();

            if ($classes !== []) {
                $script .= 'document.documentElement.classList.add('.implode(',', array_map(fn (string $class): string => json_encode($class), $classes)).');';
            }
        }

        if (Account::option('preferences.apply', true) && ($preferences['auto_timezone'] ?? false)) {
            $script .= "try{document.cookie='".self::TIMEZONE_COOKIE."='+encodeURIComponent(Intl.DateTimeFormat().resolvedOptions().timeZone)+';path=/;max-age=31536000;samesite=lax'}catch(e){}";
        }

        return $script === '' ? '' : '<script>'.$script.'</script>';
    }
}
