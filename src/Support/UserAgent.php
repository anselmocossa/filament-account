<?php

namespace Filament\Account\Support;

/**
 * Just enough of a user agent to name a device: "Chrome on macOS".
 */
final class UserAgent
{
    public function __construct(
        public readonly ?string $browser,
        public readonly ?string $platform,
        public readonly bool $isMobile,
    ) {}

    public static function parse(?string $userAgent): self
    {
        $agent = (string) $userAgent;

        $browser = match (true) {
            $agent === '' => null,
            str_contains($agent, 'Edg/') || str_contains($agent, 'EdgA/') || str_contains($agent, 'EdgiOS/') => 'Edge',
            str_contains($agent, 'OPR/') || str_contains($agent, 'Opera') => 'Opera',
            str_contains($agent, 'SamsungBrowser/') => 'Samsung Internet',
            str_contains($agent, 'Firefox/') || str_contains($agent, 'FxiOS/') => 'Firefox',
            str_contains($agent, 'CriOS/') || str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            str_contains($agent, 'curl/') => 'curl',
            default => null,
        };

        $platform = match (true) {
            $agent === '' => null,
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS X') || str_contains($agent, 'Macintosh') => 'macOS',
            str_contains($agent, 'CrOS') => 'ChromeOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };

        return new self($browser, $platform, str_contains($agent, 'Mobile') || in_array($platform, ['iPhone', 'Android'], true));
    }

    /**
     * "Chrome on macOS", "Safari", "Unknown device".
     */
    public function label(): string
    {
        if ($this->browser !== null && $this->platform !== null) {
            return __('filament-account::account.device.on', ['browser' => $this->browser, 'platform' => $this->platform]);
        }

        return $this->browser ?? $this->platform ?? __('filament-account::account.device.unknown');
    }

    /**
     * A heroicon name for the device list.
     */
    public function icon(): string
    {
        return match (true) {
            in_array($this->platform, ['iPhone', 'Android'], true) || $this->isMobile => 'heroicon-o-device-phone-mobile',
            $this->platform === 'iPad' => 'heroicon-o-device-tablet',
            default => 'heroicon-o-computer-desktop',
        };
    }
}
