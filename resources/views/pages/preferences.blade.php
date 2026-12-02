@php
    $locales = $this->locales();
    $themes = $this->themes();
    $panelTheme = $this->panelThemeId();
    $preview = $this->preview();
    $landings = $this->landingOptions();
    $showAccessibility = (bool) \Filament\Account\Account::option('preferences.accessibility', true);
    $modes = [
        'light' => ['icon' => 'heroicon-o-sun'],
        'dark' => ['icon' => 'heroicon-o-moon'],
        'system' => ['icon' => 'heroicon-o-computer-desktop'],
    ];
@endphp

<x-filament-account::layout style="preferences">
    {{-- Appearance --}}
    <x-filament-account::card
        :heading="__('filament-account::preferences.appearance.heading')"
        :description="__('filament-account::preferences.appearance.description')"
    >
        <div class="fi-account-stack">
            <div
                class="fi-account-field"
                x-data="{
                    mode: (() => { try { return localStorage.getItem('filament:theme:mode') || 'system' } catch (e) { return 'system' } })(),
                    pick(mode) {
                        this.mode = mode
                        $dispatch('theme-changed', mode)
                        $wire.rememberMode(mode)
                    },
                }"
            >
                <span class="fi-account-label" id="fi-account-mode">{{ __('filament-account::preferences.appearance.mode') }}</span>

                <div class="fi-account-choices fi-account-choices-3" role="radiogroup" aria-labelledby="fi-account-mode">
                    @foreach ($modes as $mode => $info)
                        <button
                            type="button"
                            role="radio"
                            class="fi-account-choice fi-account-mode-{{ $mode }}"
                            x-bind:class="{ 'is-active': mode === '{{ $mode }}' }"
                            x-bind:aria-checked="mode === '{{ $mode }}' ? 'true' : 'false'"
                            x-on:click="pick('{{ $mode }}')"
                        >
                            <span class="fi-account-swatch" aria-hidden="true"><i></i></span>
                            <span class="fi-account-choice-name">
                                {{ __('filament-account::preferences.appearance.'.$mode) }}
                                @if ($mode === 'system')
                                    <small>{{ __('filament-account::preferences.appearance.system_hint') }}</small>
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            @if ($themes !== [])
                <div class="fi-account-field">
                    <span class="fi-account-label" id="fi-account-theme">{{ __('filament-account::preferences.appearance.theme') }}</span>

                    <div class="fi-account-choices fi-account-choices-2" role="radiogroup" aria-labelledby="fi-account-theme">
                        @foreach ($themes as $theme)
                            @php
                                $colors = [];
                                try { $colors = $theme->values()['light'] ?? []; } catch (\Throwable) {}
                            @endphp
                            <button
                                type="button"
                                role="radio"
                                wire:key="theme-{{ $theme->getKey() }}"
                                @class(['fi-account-choice', 'is-active' => $themeId === $theme->getKey()])
                                aria-checked="{{ $themeId === $theme->getKey() ? 'true' : 'false' }}"
                                wire:click="pickTheme({{ $theme->getKey() }})"
                            >
                                <span class="fi-account-swatch" aria-hidden="true" style="background: {{ $colors['bar'] ?? 'var(--gray-100)' }}">
                                    <i style="background: {{ $colors['primary'] ?? 'var(--primary-600)' }}"></i>
                                </span>
                                <span class="fi-account-choice-name">
                                    {{ $theme->name }}
                                    @if ($theme->getKey() === $panelTheme)
                                        <small>{{ __('filament-account::preferences.appearance.theme_panel') }}</small>
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <p class="fi-account-help">{{ __('filament-account::preferences.appearance.theme_help') }}</p>
                </div>
            @endif
        </div>
    </x-filament-account::card>

    {{-- Language and region --}}
    <x-filament-account::card
        :heading="__('filament-account::preferences.region.heading')"
        :description="__('filament-account::preferences.region.description')"
    >
        <div class="fi-account-grid-2">
            <label class="fi-account-field">
                <span class="fi-account-label">{{ __('filament-account::preferences.region.language') }}</span>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="locale">
                        @foreach ($locales as $code => $name)
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

            <div class="fi-account-field">
                <label class="fi-account-field">
                    <span class="fi-account-label">{{ __('filament-account::preferences.region.timezone') }}</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="timezone">
                            @foreach ($this->timezoneOptions() as $id => $label)
                                <option value="{{ $id }}">{{ $label }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>

                <label class="fi-account-check">
                    <input type="checkbox" class="fi-checkbox-input" wire:model.live="autoTimezone" />
                    <span>{{ __('filament-account::preferences.region.auto_timezone') }}</span>
                </label>
            </div>

            <label class="fi-account-field">
                <span class="fi-account-label">{{ __('filament-account::preferences.region.date') }}</span>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="dateFormat">
                        @foreach ($this->dateOptions() as $key => $example)
                            <option value="{{ $key }}">{{ $example }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

            <label class="fi-account-field">
                <span class="fi-account-label">{{ __('filament-account::preferences.region.numbers') }}</span>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="numberFormat">
                        @foreach ($this->numberOptions() as $key => $example)
                            <option value="{{ $key }}">{{ $example }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>

            <div class="fi-account-field">
                <span class="fi-account-label">{{ __('filament-account::preferences.region.time') }}</span>
                <div class="fi-account-segmented" role="group">
                    @foreach (['24', '12'] as $clock)
                        <button
                            type="button"
                            @class(['is-active' => $timeFormat === $clock])
                            aria-pressed="{{ $timeFormat === $clock ? 'true' : 'false' }}"
                            wire:click="setTimeFormat('{{ $clock }}')"
                        >{{ __('filament-account::preferences.region.clock_'.$clock) }}</button>
                    @endforeach
                </div>
            </div>

            <div class="fi-account-field">
                <span class="fi-account-label">{{ __('filament-account::preferences.region.week_start') }}</span>
                <div class="fi-account-segmented" role="group">
                    @foreach (['monday', 'sunday'] as $day)
                        <button
                            type="button"
                            @class(['is-active' => $weekStart === $day])
                            aria-pressed="{{ $weekStart === $day ? 'true' : 'false' }}"
                            wire:click="setWeekStart('{{ $day }}')"
                        >{{ __('filament-account::preferences.region.'.$day) }}</button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Match the device's timezone when the person travels --}}
        <div
            x-data
            x-init="
                if ($wire.autoTimezone) {
                    try {
                        const zone = Intl.DateTimeFormat().resolvedOptions().timeZone
                        if (zone && zone !== $wire.timezone) $wire.syncTimezone(zone)
                    } catch (e) {}
                }
            "
        ></div>
    </x-filament-account::card>

    {{-- On sign-in --}}
    <x-filament-account::card
        :heading="__('filament-account::preferences.landing.heading')"
        :description="__('filament-account::preferences.landing.description')"
    >
        <label class="fi-account-field fi-account-field-narrow">
            <span class="fi-account-label" id="fi-account-landing">{{ __('filament-account::preferences.landing.heading') }}</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="landing" aria-labelledby="fi-account-landing">
                    @foreach ($landings as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
    </x-filament-account::card>

    {{-- Accessibility --}}
    @if ($showAccessibility)
        <x-filament-account::card
            flush
            :heading="__('filament-account::preferences.accessibility.heading')"
            :description="__('filament-account::preferences.accessibility.description')"
        >
            <x-filament-account::rows>
                @foreach (\Filament\Account\Pages\Preferences::ACCESSIBILITY as $key)
                    @php($on = (bool) ($accessibility[$key] ?? false))

                    <x-filament-account::row
                        :heading="__('filament-account::preferences.accessibility.'.$key)"
                        :description="__('filament-account::preferences.accessibility.'.$key.'_hint')"
                        wire:key="accessibility-{{ $key }}"
                    >
                        <x-slot name="actions">
                            <button
                                type="button"
                                role="switch"
                                aria-checked="{{ $on ? 'true' : 'false' }}"
                                aria-label="{{ __('filament-account::preferences.accessibility.'.$key) }}"
                                @class(['fi-account-switch', 'is-on' => $on])
                                x-on:click="document.documentElement.classList.toggle('fi-account-{{ str_replace('_', '-', $key) }}', {{ $on ? 'false' : 'true' }})"
                                wire:click="$toggle('accessibility.{{ $key }}')"
                            ></button>
                        </x-slot>
                    </x-filament-account::row>
                @endforeach
            </x-filament-account::rows>
        </x-filament-account::card>
    @endif

    <x-slot name="aside">
        <x-filament-account::summary :heading="__('filament-account::preferences.preview.heading')">
            <x-filament-account::summary.item :label="__('filament-account::preferences.preview.date')" :value="$preview['date']" />
            <x-filament-account::summary.item :label="__('filament-account::preferences.preview.long_date')" :value="$preview['long_date']" />
            <x-filament-account::summary.item :label="__('filament-account::preferences.preview.time')" :value="$preview['time']" />
            <x-filament-account::summary.item :label="__('filament-account::preferences.preview.amount')" :value="$preview['amount']" />
            <x-filament-account::summary.item :label="__('filament-account::preferences.preview.week')" :value="$preview['week']" />
        </x-filament-account::summary>

        <x-filament-account::summary :heading="__('filament-account::preferences.saved_card.heading')">
            <p class="fi-account-help">{{ __('filament-account::preferences.saved_card.description') }}</p>
        </x-filament-account::summary>
    </x-slot>
</x-filament-account::layout>
