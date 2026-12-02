@php
    $page = $this->activities();
    $days = $this->grouped($page);
    $last = $this->lastDay();
    $places = $this->places();
    $retention = $this->retentionDays();
@endphp

<x-filament-account::layout style="activity">
    <x-filament-account::card
        :heading="__('filament-account::activity.title')"
        :description="__('filament-account::activity.description', ['days' => $retention])"
        flush
    >
        <x-slot name="actions">{{ $this->exportAction }}</x-slot>

        <div class="fi-account-activity-filters">
            <div class="fi-account-activity-search">
                <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                    <x-filament::input
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        :placeholder="__('filament-account::activity.search')"
                        :aria-label="__('filament-account::activity.search')"
                    />
                </x-filament::input.wrapper>
            </div>

            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="category" :aria-label="__('filament-account::activity.all_types')">
                    <option value="">{{ __('filament-account::activity.all_types') }}</option>
                    @foreach (\Filament\Account\Pages\Activity::CATEGORIES as $category)
                        <option value="{{ $category }}">{{ __('filament-account::activity.categories.'.$category) }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>

            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="period" :aria-label="__('filament-account::activity.periods.30')">
                    @foreach (\Filament\Account\Pages\Activity::PERIODS as $period)
                        <option value="{{ $period }}">{{ __('filament-account::activity.periods.'.$period) }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>

        @if ($page->isEmpty())
            <x-filament-account::empty
                icon="heroicon-o-clock"
                :heading="__('filament-account::activity.empty_heading')"
                :description="__('filament-account::activity.empty_description')"
            >
                @if ($this->hasFilters())
                    <x-filament::button color="gray" wire:click="clearFilters">
                        {{ __('filament-account::activity.clear') }}
                    </x-filament::button>
                @endif
            </x-filament-account::empty>
        @else
            @foreach ($days as $day => $items)
                <x-filament-account::group-label>{{ $day }}</x-filament-account::group-label>

                <x-filament-account::rows>
                    @foreach ($items as $activity)
                        @php($pending = $activity->is_suspicious && $activity->review === null)

                        <x-filament-account::row
                            wire:key="activity-{{ $activity->id }}"
                            :icon="\Filament\Account\Pages\Activity::iconFor($activity)"
                            :heading="$activity->description()"
                            :tone="$pending ? 'warning' : null"
                        >
                            <div class="fi-account-row-description">
                                {{ collect([$activity->agent()->label(), $activity->location])->filter()->implode(' · ') }}
                                @if (filled($activity->ip_address))
                                    @if (filled($activity->location) || $activity->user_agent) · @endif
                                    <span class="fi-account-mono">{{ $activity->ip_address }}</span>
                                @endif
                            </div>

                            @if (! $pending && $activity->review !== null)
                                <x-slot name="badges">
                                    <x-filament::badge :color="$activity->review === 'me' ? 'gray' : 'danger'" size="sm">
                                        {{ __('filament-account::activity.reviewed_'.$activity->review) }}
                                    </x-filament::badge>
                                </x-slot>
                            @endif

                            <x-slot name="actions">
                                @if ($pending)
                                    <div class="fi-account-activity-review">
                                        <x-filament::button color="gray" size="sm" wire:click="mountAction('itWasMe', { activity: {{ $activity->id }} })">
                                            {{ __('filament-account::activity.me') }}
                                        </x-filament::button>
                                        <x-filament::button color="danger" outlined size="sm" wire:click="mountAction('itWasNotMe', { activity: {{ $activity->id }} })">
                                            {{ __('filament-account::activity.not_me') }}
                                        </x-filament::button>
                                    </div>
                                @endif

                                <time class="fi-account-activity-time" datetime="{{ $activity->created_at?->toIso8601String() }}">{{ $activity->created_at?->format('H:i') }}</time>
                            </x-slot>
                        </x-filament-account::row>
                    @endforeach
                </x-filament-account::rows>
            @endforeach
        @endif

        <x-slot name="footer">
            <span class="fi-account-help">{{ __('filament-account::activity.showing', ['count' => $page->count(), 'total' => $page->total(), 'days' => $retention]) }}</span>

            <div class="fi-account-activity-pager">
                <x-filament::button color="gray" size="sm" icon="heroicon-m-chevron-left" wire:click="previousPage" :disabled="$page->onFirstPage()">
                    {{ __('filament-account::activity.previous') }}
                </x-filament::button>
                <x-filament::button color="gray" size="sm" icon="heroicon-m-chevron-right" icon-position="after" wire:click="nextPage" :disabled="! $page->hasMorePages()">
                    {{ __('filament-account::activity.next') }}
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament-account::card>

    <x-slot name="aside">
        <x-filament-account::summary :heading="__('filament-account::activity.last_24h.heading')">
            <x-filament-account::summary.item :label="__('filament-account::activity.last_24h.sign_ins')" :value="$last['sign_ins']" />

            <x-filament-account::summary.item :label="__('filament-account::activity.last_24h.failed')">
                @if ($last['failed'] > 0)
                    <x-filament::badge color="warning" size="sm">{{ $last['failed'] }}</x-filament::badge>
                @else
                    {{ $last['failed'] }}
                @endif
            </x-filament-account::summary.item>

            <x-filament-account::summary.item :label="__('filament-account::activity.last_24h.changes')" :value="$last['changes']" />

            @if ($last['api'] !== null)
                <x-filament-account::summary.item :label="__('filament-account::activity.last_24h.api')" :value="number_format($last['api'], 0, ',', ' ')" />
            @endif
        </x-filament-account::summary>

        <x-filament-account::summary :heading="__('filament-account::activity.where.heading', ['days' => 30])">
            @forelse ($places as $place)
                <x-filament-account::summary.item :label="$place['label']" :value="$place['count']" />
            @empty
                <p>{{ __('filament-account::activity.where.none') }}</p>
            @endforelse

            @if (\Filament\Account\Pages\Security::canAccess())
                <a href="{{ \Filament\Account\Pages\Security::getUrl() }}" class="fi-account-summary-link">
                    {{ __('filament-account::activity.where.devices') }}
                    <x-filament::icon icon="heroicon-m-chevron-right" class="fi-account-activity-chevron" />
                </a>
            @endif
        </x-filament-account::summary>

        <x-filament-account::summary :heading="__('filament-account::activity.alerts.heading')">
            <p>{{ __('filament-account::activity.alerts.text', ['count' => max(1, (int) \Filament\Account\Account::option('activity.failed_logins_alert', 3))]) }}</p>
        </x-filament-account::summary>
    </x-slot>
</x-filament-account::layout>
