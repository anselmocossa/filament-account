@php
    $url = $this->url();
    $tools = $this->tools();
    $authorizations = $this->authorizations();
    $recent = $this->recentRequests();
@endphp

<x-filament-account::layout style="mcp">
    <x-filament-account::card
        :heading="__('filament-account::mcp.title')"
        :description="__('filament-account::mcp.description', ['app' => $this->serverName()])"
    >
        <x-slot name="actions">
            @if ($url !== null)
                <x-filament::badge color="success" icon="heroicon-m-signal">{{ __('filament-account::mcp.on') }}</x-filament::badge>
            @endif
        </x-slot>

        @if ($url === null)
            <x-filament-account::empty
                icon="heroicon-o-command-line"
                :heading="__('filament-account::mcp.no_address')"
                :description="__('filament-account::mcp.no_address_help')"
            />
        @else
            <div class="fi-account-stack" x-data="{ copied: false }">
                <div class="fi-account-mcp-label">{{ __('filament-account::mcp.address') }}</div>

                <div class="fi-account-mcp-address">
                    <input type="text" readonly value="{{ $url }}" class="fi-account-mcp-url" aria-label="{{ __('filament-account::mcp.address') }}" />

                    <x-filament::icon-button
                        color="gray"
                        icon="heroicon-o-clipboard-document"
                        :label="__('filament-account::mcp.copy')"
                        x-on:click="window.navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($url) }}); copied = true; setTimeout(() => copied = false, 2000)"
                        x-tooltip="copied ? {{ \Illuminate\Support\Js::from(__('filament-account::mcp.copied')) }} : {{ \Illuminate\Support\Js::from(__('filament-account::mcp.copy')) }}"
                    />
                </div>

                <p class="fi-account-help">
                    {{ __('filament-account::mcp.address_help') }}
                    @if (filled($this->docsUrl()))
                        <a href="{{ $this->docsUrl() }}" target="_blank" rel="noopener" class="fi-account-mcp-link">{{ __('filament-account::mcp.documentation') }}</a>
                    @endif
                </p>
            </div>
        @endif
    </x-filament-account::card>

    @if ($url !== null)
        <x-filament-account::card
            id="fi-account-mcp-connect"
            :heading="__('filament-account::mcp.connect.heading')"
            :description="__('filament-account::mcp.connect.description')"
        >
            <x-slot name="actions">{{ $this->manualAction }}</x-slot>

            <div class="fi-account-mcp-clients">
                @foreach ($this->clients() as $key => $client)
                    <div class="fi-account-mcp-client">
                        <span class="fi-account-mcp-tile">{{ $client['initials'] }}</span>
                        <div>
                            <div class="fi-account-mcp-client-name">{{ $client['name'] }}</div>
                            <div class="fi-account-mcp-client-hint">{{ $client['hint'] }}</div>
                        </div>

                        @if ($client['action'] === 'add')
                            <x-filament::button color="gray" size="sm" wire:click="mountAction('connect', { client: {{ \Illuminate\Support\Js::from($key) }} })">
                                {{ __('filament-account::mcp.connect.add') }}
                            </x-filament::button>
                        @else
                            <div x-data="{ copied: false }">
                                <x-filament::button
                                    color="gray"
                                    size="sm"
                                    x-on:click="window.navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($client['copy']) }}); copied = true; setTimeout(() => copied = false, 2000)"
                                >
                                    <span x-show="! copied">{{ __('filament-account::mcp.connect.copy') }}</span>
                                    <span x-show="copied" x-cloak>{{ __('filament-account::mcp.copied') }}</span>
                                </x-filament::button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-filament-account::card>
    @endif

    <x-filament-account::card
        :heading="__('filament-account::mcp.authorized.heading')"
        :description="__('filament-account::mcp.authorized.description')"
        flush
    >
        @if ($authorizations->isEmpty())
            <x-filament-account::empty
                icon="heroicon-o-sparkles"
                :heading="__('filament-account::mcp.authorized.empty_heading')"
                :description="__('filament-account::mcp.authorized.empty_description')"
            >
                @if ($url !== null)
                    <x-filament::button tag="a" href="#fi-account-mcp-connect" color="gray">
                        {{ __('filament-account::mcp.authorized.empty_action') }}
                    </x-filament::button>
                @endif
            </x-filament-account::empty>
        @else
            <x-filament-account::rows>
                @foreach ($authorizations as $authorization)
                    <div class="fi-account-row" wire:key="mcp-authorization-{{ $authorization->id }}">
                        <span class="fi-account-mcp-tile fi-account-mcp-tile-soft">{{ $authorization->initials() }}</span>

                        <div class="fi-account-row-text">
                            <div class="fi-account-row-heading">
                                <span>{{ $authorization->name }}</span>
                                <x-filament::badge color="gray" size="sm">{{ __('filament-account::mcp.authorized.oauth') }}</x-filament::badge>
                            </div>

                            <div class="fi-account-row-description">
                                {{ collect([
                                    $authorization->createdAt ? __('filament-account::mcp.authorized.on', ['date' => $authorization->createdAt->format('d/m/Y')]) : null,
                                    $authorization->lastUsedAt
                                        ? __('filament-account::mcp.authorized.last', ['time' => $authorization->lastUsedAt->diffForHumans()])
                                        : __('filament-account::mcp.authorized.never'),
                                    $authorization->requests !== null ? __('filament-account::mcp.authorized.requests', ['count' => number_format($authorization->requests, 0, ',', ' ')]) : null,
                                ])->filter()->implode(' · ') }}
                            </div>
                        </div>

                        <div class="fi-account-row-actions">
                            <x-filament::button color="danger" outlined size="sm" wire:click="mountAction('revoke', { id: {{ \Illuminate\Support\Js::from($authorization->id) }} })">
                                {{ __('filament-account::mcp.authorized.revoke') }}
                            </x-filament::button>
                        </div>
                    </div>
                @endforeach
            </x-filament-account::rows>
        @endif
    </x-filament-account::card>

    <x-slot name="aside">
        <x-filament-account::summary :heading="__('filament-account::mcp.can_do.heading')">
            @if ($tools === null)
                <p>{{ __('filament-account::mcp.can_do.unknown') }}</p>
            @else
                <x-filament-account::summary.item :label="__('filament-account::mcp.can_do.read')" :value="$tools['read']" />
                <x-filament-account::summary.item :label="__('filament-account::mcp.can_do.write')" :value="$tools['write']" />

                @if ($tools['role'] !== null)
                    <x-filament-account::summary.item :label="__('filament-account::mcp.can_do.role')" :value="$tools['role']" />
                @endif

                <p class="fi-account-help">{{ __('filament-account::mcp.can_do.note') }}</p>
            @endif
        </x-filament-account::summary>

        <x-filament-account::summary :heading="__('filament-account::mcp.recent.heading')">
            @forelse ($recent as $activity)
                @php($tool = $activity->properties['tool'] ?? null)
                <div class="fi-account-kv" wire:key="mcp-recent-{{ $activity->id }}">
                    <span @class(['fi-account-kv-label', 'fi-account-mcp-recent', 'fi-account-mono' => filled($tool)])>{{ filled($tool) ? $tool : $activity->description() }}</span>
                    <span class="fi-account-kv-value fi-account-mcp-when">{{ $activity->created_at?->diffForHumans(['short' => true]) }}</span>
                </div>
            @empty
                <p>{{ __('filament-account::mcp.recent.empty') }}</p>
            @endforelse

            <a href="{{ \Filament\Account\Pages\Activity::getUrl(['category' => 'mcp']) }}" class="fi-account-summary-link">
                {{ __('filament-account::mcp.recent.see') }}
                <x-filament::icon icon="heroicon-m-chevron-right" class="fi-account-mcp-chevron" />
            </a>
        </x-filament-account::summary>
    </x-slot>
</x-filament-account::layout>
