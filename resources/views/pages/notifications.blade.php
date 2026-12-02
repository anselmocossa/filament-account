@php
    $user = $this->user();
    $offered = $this->visibleChannels();
    $groups = $this->groupedEvents();
    $stats = $this->inboxStats();
    $inboxUrl = $this->inboxUrl();
    $channelIcons = [
        'database' => 'heroicon-o-bell',
        'mail' => 'heroicon-o-envelope',
        'sms' => 'heroicon-o-device-phone-mobile',
        'whatsapp' => 'heroicon-o-chat-bubble-oval-left',
    ];
@endphp

<x-filament-account::layout style="notifications">
    {{-- Channels --}}
    <x-filament-account::card
        flush
        :heading="__('filament-account::notifications.channels.heading')"
        :description="__('filament-account::notifications.channels.description')"
    >
        <x-filament-account::rows>
            @foreach ($offered as $channel)
                @php
                    $usable = \Filament\Account\Notifications\NotificationRouter::usable($user, $channel);
                    $on = ($channels[$channel] ?? false) && $usable;
                @endphp

                <x-filament-account::row
                    :icon="$channelIcons[$channel]"
                    :heading="__('filament-account::notifications.channels.'.$channel)"
                    :description="$this->channelHint($channel)"
                >
                    <x-slot name="actions">
                        <button
                            type="button"
                            role="switch"
                            aria-checked="{{ $on ? 'true' : 'false' }}"
                            aria-label="{{ __('filament-account::notifications.channels.'.$channel) }}"
                            @class(['fi-account-switch', 'is-on' => $on])
                            wire:click="toggleChannel('{{ $channel }}')"
                            @disabled(! $usable)
                        ></button>
                    </x-slot>
                </x-filament-account::row>
            @endforeach
        </x-filament-account::rows>
    </x-filament-account::card>

    {{-- The matrix --}}
    <x-filament-account::card
        flush
        :heading="__('filament-account::notifications.events.heading')"
        :description="__('filament-account::notifications.events.description')"
    >
        @if ($groups !== [])
            <x-slot name="actions">
                <x-filament::button color="gray" size="sm" icon="heroicon-o-arrow-path" wire:click="resetEvents">
                    {{ __('filament-account::notifications.events.reset') }}
                </x-filament::button>
            </x-slot>
        @endif

        <div class="fi-account-matrix-scroll">
            <table class="fi-account-matrix">
                <thead>
                    <tr>
                        <th scope="col" class="fi-account-matrix-notice">{{ __('filament-account::notifications.events.notice') }}</th>
                        @foreach ($offered as $channel)
                            <th scope="col" class="fi-account-matrix-channel">
                                {{ __('filament-account::notifications.channels.'.$channel) }}
                                @if (! ($channels[$channel] ?? false))
                                    <small>{{ __('filament-account::notifications.events.off') }}</small>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>

                @foreach ($groups as $group => $events)
                    <tbody wire:key="group-{{ md5($group) }}">
                        <tr class="fi-account-matrix-group">
                            <th colspan="{{ count($offered) + 1 }}" scope="colgroup">{{ $group }}</th>
                        </tr>

                        @foreach ($events as $event)
                            <tr wire:key="event-{{ $event->getKey() }}">
                                <th scope="row" class="fi-account-matrix-notice">
                                    <span class="fi-account-matrix-label">{{ $event->getLabel() }}</span>
                                    @if (filled($event->getDescription()))
                                        <span class="fi-account-matrix-hint">{{ $event->getDescription() }}</span>
                                    @endif
                                </th>

                                @foreach ($offered as $channel)
                                    @php
                                        $allowed = in_array($channel, $event->getChannels(), true);
                                        $editable = $this->cellEditable($event, $channel);
                                        $checked = $this->cellChecked($event, $channel);
                                    @endphp
                                    <td class="fi-account-matrix-cell">
                                        @if ($allowed)
                                            <input
                                                type="checkbox"
                                                class="fi-checkbox-input"
                                                aria-label="{{ $event->getLabel() }}: {{ __('filament-account::notifications.channels.'.$channel) }}"
                                                @checked($checked)
                                                @disabled(! $editable)
                                                wire:click="toggleEvent('{{ $event->getKey() }}', '{{ $channel }}')"
                                            />
                                        @else
                                            <span class="fi-account-matrix-na">{{ __('filament-account::notifications.events.na') }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>

        @if (count($groups) === 1)
            <x-filament-account::empty
                icon="heroicon-o-bell-slash"
                :heading="__('filament-account::notifications.events.empty_heading')"
                :description="__('filament-account::notifications.events.empty_description')"
            />
        @endif
    </x-filament-account::card>

    {{-- Digest --}}
    @if ($this->digestEnabled())
        <x-filament-account::card
            :heading="__('filament-account::notifications.digest.heading')"
            :description="__('filament-account::notifications.digest.description')"
        >
            <div class="fi-account-fields">
                <div class="fi-account-field">
                    <span class="fi-account-label">{{ __('filament-account::notifications.digest.frequency') }}</span>
                    <div class="fi-account-segmented" role="group">
                        @foreach (['daily', 'weekly', 'never'] as $frequency)
                            <button
                                type="button"
                                @class(['is-active' => ($digest['frequency'] ?? 'never') === $frequency])
                                aria-pressed="{{ ($digest['frequency'] ?? 'never') === $frequency ? 'true' : 'false' }}"
                                wire:click="setFrequency('{{ $frequency }}')"
                            >{{ __('filament-account::notifications.digest.'.$frequency) }}</button>
                        @endforeach
                    </div>
                </div>

                @if (($digest['frequency'] ?? 'never') === 'weekly')
                    <label class="fi-account-field">
                        <span class="fi-account-label">{{ __('filament-account::notifications.digest.day') }}</span>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="digest.day">
                                @foreach (__('filament-account::notifications.digest.days') as $number => $label)
                                    <option value="{{ $number }}">{{ $label }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </label>
                @endif

                @if (($digest['frequency'] ?? 'never') !== 'never')
                    <label class="fi-account-field">
                        <span class="fi-account-label">{{ __('filament-account::notifications.digest.time') }}</span>
                        <x-filament::input.wrapper>
                            <x-filament::input type="time" wire:model.live.debounce.600ms="digest.time" />
                        </x-filament::input.wrapper>
                    </label>
                @endif
            </div>

            @if (($digest['frequency'] ?? 'never') !== 'never' && ! ($channels['mail'] ?? false))
                <p class="fi-account-help fi-account-help-warning">{{ __('filament-account::notifications.digest.mail_off') }}</p>
            @endif
        </x-filament-account::card>
    @endif

    {{-- Do not disturb --}}
    @if ($this->quietEnabled())
        <x-filament-account::card
            :heading="__('filament-account::notifications.quiet.heading')"
            :description="__('filament-account::notifications.quiet.description')"
        >
            <x-slot name="actions">
                <button
                    type="button"
                    role="switch"
                    aria-checked="{{ ($quiet['enabled'] ?? false) ? 'true' : 'false' }}"
                    aria-label="{{ __('filament-account::notifications.quiet.heading') }}"
                    @class(['fi-account-switch', 'is-on' => ($quiet['enabled'] ?? false)])
                    wire:click="toggleQuiet"
                ></button>
            </x-slot>

            @if ($quiet['enabled'] ?? false)
                <div class="fi-account-fields">
                    <label class="fi-account-field">
                        <span class="fi-account-label">{{ __('filament-account::notifications.quiet.from') }}</span>
                        <x-filament::input.wrapper>
                            <x-filament::input type="time" wire:model.live.debounce.600ms="quiet.from" />
                        </x-filament::input.wrapper>
                    </label>

                    <label class="fi-account-field">
                        <span class="fi-account-label">{{ __('filament-account::notifications.quiet.to') }}</span>
                        <x-filament::input.wrapper>
                            <x-filament::input type="time" wire:model.live.debounce.600ms="quiet.to" />
                        </x-filament::input.wrapper>
                    </label>

                    <label class="fi-account-check">
                        <input type="checkbox" class="fi-checkbox-input" wire:model.live="quiet.weekends" />
                        <span>{{ __('filament-account::notifications.quiet.weekends') }}</span>
                    </label>
                </div>
            @endif
        </x-filament-account::card>
    @endif

    <x-slot name="aside">
        @if (\Filament\Account\Notifications\NotificationRouter::hasInbox() || filled($inboxUrl))
            <x-filament-account::summary :heading="__('filament-account::notifications.inbox.heading')">
                <x-filament-account::summary.item :label="__('filament-account::notifications.inbox.unread')" :value="$stats['unread']" />
                <x-filament-account::summary.item :label="__('filament-account::notifications.inbox.week')" :value="$stats['week']" />
                <x-filament-account::summary.item :label="__('filament-account::notifications.inbox.silenced')" :value="$stats['silenced']" />

                @if (filled($inboxUrl))
                    <a href="{{ $inboxUrl }}" class="fi-account-summary-link">
                        {{ __('filament-account::notifications.inbox.open') }}
                        <x-filament::icon icon="heroicon-o-arrow-right" class="fi-account-link-icon" />
                    </a>
                @endif
            </x-filament-account::summary>
        @endif

        <x-filament-account::summary :heading="__('filament-account::notifications.test.heading')">
            <p class="fi-account-help">{{ __('filament-account::notifications.test.description') }}</p>

            <x-filament::button color="gray" outlined icon="heroicon-o-paper-airplane" class="fi-account-block" wire:click="sendTest">
                {{ __('filament-account::notifications.test.button') }}
            </x-filament::button>
        </x-filament-account::summary>
    </x-slot>
</x-filament-account::layout>
