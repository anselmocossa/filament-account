<?php

namespace Filament\Account\Pages;

use Carbon\CarbonImmutable;
use Closure;
use DateTimeZone;
use Filament\Account\Account;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Throwable;

/**
 * Appearance, language and region, the first page after sign-in and
 * accessibility. Every choice saves by itself, in account_settings.preferences.
 */
class Preferences extends AccountPage
{
    protected static string $key = 'preferences';

    protected static string $group = 'personal';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament-account::pages.preferences';

    /**
     * Date formats by key, as PHP date() formats.
     */
    public const DATE_FORMATS = [
        'dmy_slash' => 'd/m/Y',
        'mdy_slash' => 'm/d/Y',
        'ymd_dash' => 'Y-m-d',
        'dmy_dot' => 'd.m.Y',
    ];

    /**
     * Number formats by key: thousands separator and decimal separator.
     */
    public const NUMBER_FORMATS = [
        'space_comma' => [' ', ','],
        'dot_comma' => ['.', ','],
        'comma_dot' => [',', '.'],
    ];

    public const ACCESSIBILITY = ['larger_text', 'more_contrast', 'underline_links', 'reduce_motion'];

    public string $locale = '';

    public string $timezone = '';

    public bool $autoTimezone = false;

    public string $dateFormat = 'dmy_slash';

    public string $numberFormat = 'space_comma';

    public string $timeFormat = '24';

    public string $weekStart = 'monday';

    public string $landing = 'last';

    /**
     * @var array<string, bool>
     */
    public array $accessibility = [];

    public ?int $themeId = null;

    public function mount(): void
    {
        $stored = (array) (Account::settings($this->user())->preferences ?? []);
        $locales = $this->locales();

        $this->locale = is_string($stored['locale'] ?? null) && isset($locales[$stored['locale']])
            ? $stored['locale']
            : (isset($locales[app()->getLocale()]) ? app()->getLocale() : (string) array_key_first($locales));

        $this->timezone = is_string($stored['timezone'] ?? null) && in_array($stored['timezone'], $this->timezoneIds(), true)
            ? $stored['timezone']
            : (string) config('app.timezone', 'UTC');

        $this->autoTimezone = (bool) ($stored['auto_timezone'] ?? false);
        $this->dateFormat = isset(static::DATE_FORMATS[$stored['date_format'] ?? '']) ? $stored['date_format'] : 'dmy_slash';
        $this->numberFormat = isset(static::NUMBER_FORMATS[$stored['number_format'] ?? '']) ? $stored['number_format'] : 'space_comma';
        $this->timeFormat = ($stored['time_format'] ?? '24') === '12' ? '12' : '24';
        $this->weekStart = ($stored['week_start'] ?? 'monday') === 'sunday' ? 'sunday' : 'monday';
        $this->landing = is_string($stored['landing'] ?? null) && isset($this->landingOptions()[$stored['landing']]) ? $stored['landing'] : 'last';

        foreach (static::ACCESSIBILITY as $key) {
            $this->accessibility[$key] = (bool) ($stored['accessibility'][$key] ?? false);
        }

        $this->themeId = $this->currentThemeId();
    }

    // Options -----------------------------------------------------------------

    /**
     * @return array<string, string>
     */
    public function locales(): array
    {
        return (array) Account::option('preferences.locales', ['en' => 'English']);
    }

    /**
     * @return array<int, string>
     */
    public function timezoneIds(): array
    {
        $configured = Account::option('preferences.timezones');

        return is_array($configured) && $configured !== []
            ? array_values(array_intersect($configured, timezone_identifiers_list()))
            : timezone_identifiers_list();
    }

    /**
     * "Maputo (CAT, UTC+02:00)", by identifier.
     *
     * @return array<string, string>
     */
    public function timezoneOptions(): array
    {
        $now = CarbonImmutable::now();
        $options = [];

        foreach ($this->timezoneIds() as $id) {
            $zone = $now->setTimezone(new DateTimeZone($id));
            $city = str_replace('_', ' ', Str::afterLast($id, '/'));

            $options[$id] = $id === 'UTC' ? 'UTC' : "{$city} ({$zone->format('T')}, UTC{$zone->format('P')})";
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public function landingOptions(): array
    {
        $configured = Account::option('preferences.landing_pages');

        if ($configured instanceof Closure) {
            $configured = app()->call($configured);
        }

        $options = ['last' => __('filament-account::preferences.landing.last')];

        if (! is_array($configured) || $configured === []) {
            return $options + ['dashboard' => __('filament-account::preferences.landing.dashboard')];
        }

        return $options + array_map('strval', $configured);
    }

    /**
     * @return array<string, string>
     */
    public function dateOptions(): array
    {
        $now = CarbonImmutable::now($this->timezone ?: null);

        return array_map(fn (string $format): string => $now->format($format), static::DATE_FORMATS);
    }

    /**
     * @return array<string, string>
     */
    public function numberOptions(): array
    {
        return array_map(fn (string $key): string => static::formatNumber(1234567.89, $key), array_combine(array_keys(static::NUMBER_FORMATS), array_keys(static::NUMBER_FORMATS)));
    }

    public static function formatNumber(float $value, string $key, int $decimals = 2): string
    {
        [$thousands, $decimal] = static::NUMBER_FORMATS[$key] ?? static::NUMBER_FORMATS['space_comma'];

        return number_format($value, $decimals, $decimal, $thousands);
    }

    public static function timeFormatString(string $clock): string
    {
        return $clock === '12' ? 'h:i A' : 'H:i';
    }

    /**
     * The lines of "How it looks", worked out from the page's current state.
     *
     * @return array<string, string>
     */
    public function preview(): array
    {
        $now = CarbonImmutable::now($this->timezone ?: null)->locale($this->locale ?: app()->getLocale());
        $weekday = Str::before($now->translatedFormat('l'), '-');
        $month = ucfirst($now->translatedFormat('F'));

        return [
            'date' => $now->format(static::DATE_FORMATS[$this->dateFormat]),
            'long_date' => __('filament-account::preferences.preview.long_date_format', [
                'weekday' => $weekday,
                'day' => $now->day,
                'month' => $month,
            ], $this->locale ?: null),
            'time' => $now->format(static::timeFormatString($this->timeFormat)),
            'amount' => static::formatNumber(86420, $this->numberFormat).' '.__('filament-account::preferences.preview.currency'),
            'week' => __('filament-account::preferences.preview.week_'.$this->weekStart),
        ];
    }

    // Appearance (the account theme needs the Grafite plugin) --------------------------

    protected function resolver(): ?object
    {
        $class = '\\Filament\\Grafite\\Themes\\ThemeResolver';

        if (! class_exists($class)) {
            return null;
        }

        try {
            return $class::make();
        } catch (Throwable) {
            return null;
        }
    }

    protected function panelId(): ?string
    {
        return Filament::getCurrentOrDefaultPanel()?->getId();
    }

    /**
     * The themes the person can pick, as id => theme, or none when the
     * panel does not offer a choice.
     *
     * @return array<int, object>
     */
    public function themes(): array
    {
        $resolver = $this->resolver();
        $panel = $this->panelId();

        if ($resolver === null || $panel === null) {
            return [];
        }

        try {
            if (! $resolver->allowsChoice($panel)) {
                return [];
            }

            $options = $resolver->options($panel)->all();
        } catch (Throwable) {
            return [];
        }

        return count($options) > 1 ? array_values($options) : [];
    }

    public function panelThemeId(): ?int
    {
        try {
            return $this->resolver()?->forPanel((string) $this->panelId())->getKey();
        } catch (Throwable) {
            return null;
        }
    }

    protected function currentThemeId(): ?int
    {
        try {
            return $this->resolver()?->current((string) $this->panelId(), $this->user())['theme']->getKey();
        } catch (Throwable) {
            return null;
        }
    }

    protected function currentMode(): ?string
    {
        try {
            return $this->resolver()?->current((string) $this->panelId(), $this->user())['mode'];
        } catch (Throwable) {
            return null;
        }
    }

    public function pickTheme(int $id): void
    {
        $known = collect($this->themes())->map(fn (object $theme): int => $theme->getKey());

        if (! $known->contains($id)) {
            return;
        }

        $this->themeId = $id;

        try {
            $this->resolver()?->choose((string) $this->panelId(), $this->user(), $id, $this->currentMode());
        } catch (Throwable $exception) {
            report($exception);

            return;
        }

        $this->saved('theme');
    }

    /**
     * The mode lives in the browser; with Grafite the account keeps it too, so
     * it follows the person to another device.
     */
    public function rememberMode(string $mode): void
    {
        if (! in_array($mode, ['light', 'dark', 'system'], true) || $this->resolver() === null) {
            return;
        }

        try {
            $this->resolver()->choose((string) $this->panelId(), $this->user(), $this->themeId, $mode);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    // Saving ---------------------------------------------------------------------------

    public function updated(string $name): void
    {
        $property = Str::before($name, '.');

        if (! in_array($property, ['locale', 'timezone', 'autoTimezone', 'dateFormat', 'numberFormat', 'timeFormat', 'weekStart', 'landing', 'accessibility'], true)) {
            return;
        }

        $this->persist($property);
    }

    public function setTimeFormat(string $clock): void
    {
        $this->timeFormat = $clock;

        $this->persist('timeFormat');
    }

    public function setWeekStart(string $day): void
    {
        $this->weekStart = $day;

        $this->persist('weekStart');
    }

    /**
     * The browser's timezone, when "match the device" is on.
     */
    public function syncTimezone(string $timezone): void
    {
        if ($this->autoTimezone && $timezone !== $this->timezone && in_array($timezone, $this->timezoneIds(), true)) {
            $this->timezone = $timezone;

            $this->persist('timezone');
        }
    }

    protected function persist(string $what): void
    {
        $user = $this->user();
        $settings = Account::settings($user);
        $stored = (array) ($settings->preferences ?? []);

        $locales = $this->locales();
        $this->locale = isset($locales[$this->locale]) ? $this->locale : (string) ($stored['locale'] ?? array_key_first($locales));
        $this->timezone = in_array($this->timezone, $this->timezoneIds(), true) ? $this->timezone : (string) ($stored['timezone'] ?? config('app.timezone', 'UTC'));
        $this->dateFormat = isset(static::DATE_FORMATS[$this->dateFormat]) ? $this->dateFormat : 'dmy_slash';
        $this->numberFormat = isset(static::NUMBER_FORMATS[$this->numberFormat]) ? $this->numberFormat : 'space_comma';
        $this->timeFormat = $this->timeFormat === '12' ? '12' : '24';
        $this->weekStart = $this->weekStart === 'sunday' ? 'sunday' : 'monday';
        $this->landing = isset($this->landingOptions()[$this->landing]) ? $this->landing : 'last';

        $accessibility = [];

        foreach (static::ACCESSIBILITY as $key) {
            $accessibility[$key] = (bool) ($this->accessibility[$key] ?? false);
        }

        $this->accessibility = $accessibility;
        $languageChanged = ($stored['locale'] ?? app()->getLocale()) !== $this->locale;

        $settings->forceFill(['preferences' => [
            ...$stored,
            'locale' => $this->locale,
            'timezone' => $this->timezone,
            'auto_timezone' => $this->autoTimezone,
            'date_format' => $this->dateFormat,
            'number_format' => $this->numberFormat,
            'time_format' => $this->timeFormat,
            'week_start' => $this->weekStart,
            'landing' => $this->landing,
            'accessibility' => $accessibility,
        ]])->save();

        $this->saved($what);

        if ($languageChanged) {
            // The language is set before the page paints.
            $this->redirect(static::getUrl());
        }
    }

    protected function saved(string $what): void
    {
        Account::log($this->user(), 'preferences.updated', ['section' => $what]);

        Notification::make()->title(__('filament-account::preferences.saved'))->success()->duration(2000)->send();
    }
}
