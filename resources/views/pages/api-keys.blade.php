@php
    $rows = $this->rows();
    $counts = $this->counts();
    $limit = \Filament\Account\ApiKeys\ApiKeyManager::limit();
    $revokeDays = (int) \Filament\Account\Account::option('api_keys.unused_revoke_days', 90);
    $warningDays = (int) \Filament\Account\Account::option('api_keys.warning_days', 14);
    $baseUrl = rtrim((string) \Filament\Account\Account::option('api_keys.base_url'), '/');
    $docsUrl = \Filament\Account\Account::option('api_keys.docs_url');
    $mcpUrl = \Filament\Account\Account::option('mcp.url');
    $soonKey = collect($rows)->firstWhere('soon', true);
@endphp

<x-filament-account::layout style="api-keys">
    <x-filament-account::card
        :heading="__('filament-account::api_keys.heading')"
        :description="__('filament-account::api_keys.description')"
        flush
    >
        <x-slot name="actions">
            {{ $this->createKeyAction }}
        </x-slot>

        @if ($rows === [])
            <x-filament-account::empty
                icon="heroicon-o-key"
                :heading="__('filament-account::api_keys.empty.heading')"
                :description="__('filament-account::api_keys.empty.description')"
            >
                {{ $this->createKeyAction }}
            </x-filament-account::empty>
        @else
            <div class="fi-account-keys">
                <div class="fi-account-keys-head">
                    <span>{{ __('filament-account::api_keys.columns.name') }}</span>
                    <span>{{ __('filament-account::api_keys.columns.permissions') }}</span>
                    <span>{{ __('filament-account::api_keys.columns.last_used') }}</span>
                    <span>{{ __('filament-account::api_keys.columns.expires') }}</span>
                    <span class="fi-account-ak-sr">{{ __('filament-account::api_keys.columns.actions') }}</span>
                </div>

                @foreach ($rows as $row)
                    <div class="fi-account-key" wire:key="key-{{ $row['id'] }}">
                        <span class="fi-account-key-icon">
                            <x-filament::icon icon="heroicon-o-key" />
                        </span>

                        <div class="fi-account-key-name">
                            <span class="fi-account-key-title">{{ $row['name'] }}</span>
                            <span class="fi-account-mono fi-account-muted">{{ $row['hint'] }}</span>
                        </div>

                        <div class="fi-account-key-permissions">
                            <span class="fi-account-key-level">{{ $row['level'] }}</span>
                            @if ($row['resources'] !== '')
                                <span class="fi-account-muted">{{ $row['resources'] }}</span>
                            @endif
                        </div>

                        <div class="fi-account-key-used">
                            <span>{{ $row['last_used'] }}</span>
                            @if (filled($row['last_ip']))
                                <span class="fi-account-mono fi-account-muted">{{ $row['last_ip'] }}</span>
                            @endif
                        </div>

                        <div class="fi-account-key-expires">
                            @if ($row['expires'] === null)
                                <span>{{ $row['expires_human'] }}</span>
                            @elseif ($row['soon'])
                                <x-filament::badge color="warning" size="sm">{{ $row['soon_label'] }}</x-filament::badge>
                                <span>
                                    <span class="fi-account-muted">{{ $row['expires'] }}</span>
                                    <span class="fi-account-muted">&middot;</span>
                                    <button type="button" class="fi-account-ak-link" wire:click="mountAction('renewKey', { key: {{ $row['id'] }} })">
                                        {{ __('filament-account::api_keys.renew') }}
                                    </button>
                                </span>
                            @else
                                <span>{{ $row['expires'] }}</span>
                                <span class="fi-account-muted">{{ $row['expires_human'] }}</span>
                            @endif
                        </div>

                        <div class="fi-account-key-actions">
                            <x-filament::dropdown placement="bottom-end">
                                <x-slot name="trigger">
                                    <x-filament::icon-button
                                        icon="heroicon-m-ellipsis-horizontal"
                                        :label="__('filament-account::api_keys.more')"
                                    />
                                </x-slot>

                                <x-filament::dropdown.list>
                                    <x-filament::dropdown.list.item
                                        icon="heroicon-m-arrow-path"
                                        wire:click="mountAction('renewKey', { key: {{ $row['id'] }} })"
                                    >
                                        {{ __('filament-account::api_keys.renew') }}
                                    </x-filament::dropdown.list.item>
                                    <x-filament::dropdown.list.item
                                        icon="heroicon-m-trash"
                                        color="danger"
                                        wire:click="mountAction('revokeKey', { key: {{ $row['id'] }} })"
                                    >
                                        {{ __('filament-account::api_keys.revoke') }}
                                    </x-filament::dropdown.list.item>
                                </x-filament::dropdown.list>
                            </x-filament::dropdown>
                        </div>
                    </div>
                @endforeach
            </div>

            <x-slot name="footer">
                <span class="fi-account-help">
                    @if ($revokeDays > 0)
                        {{ __('filament-account::api_keys.footer', ['count' => count($rows), 'limit' => $limit, 'days' => $revokeDays]) }}
                    @else
                        {{ __('filament-account::api_keys.footer_no_revoke', ['count' => count($rows), 'limit' => $limit]) }}
                    @endif
                </span>

                @if ($soonKey)
                    <span class="fi-account-ak-mobile-only">
                        <x-filament::button
                            color="gray"
                            wire:click="mountAction('renewKey', { key: {{ $soonKey['id'] }} })"
                        >
                            {{ __('filament-account::api_keys.renew_expiring') }}
                        </x-filament::button>
                    </span>
                @endif

                {{ $this->revokeAllKeysAction }}
            </x-slot>
        @endif
    </x-filament-account::card>

    @if (filled($baseUrl))
        <x-filament-account::card
            :heading="__('filament-account::api_keys.use.heading')"
            :description="__('filament-account::api_keys.use.description')"
        >
            @if (filled($docsUrl))
                <x-slot name="actions">
                    <x-filament::button
                        color="gray"
                        tag="a"
                        :href="$docsUrl"
                        target="_blank"
                        icon="heroicon-o-book-open"
                    >
                        {{ __('filament-account::account.actions.documentation') }}
                    </x-filament::button>
                </x-slot>
            @endif

            <div class="fi-account-stack" x-data="{ copied: false }">
                <div class="fi-account-ak-label">{{ __('filament-account::api_keys.use.base_url') }}</div>

                <div class="fi-account-ak-copy">
                    <code class="fi-account-ak-copy-value fi-account-mono">{{ $baseUrl }}</code>

                    <x-filament::icon-button
                        color="gray"
                        icon="heroicon-o-clipboard-document"
                        :label="__('filament-account::api_keys.use.copy')"
                        x-on:click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($baseUrl) }}); copied = true; setTimeout(() => copied = false, 2000)"
                    />
                    <span class="fi-account-ak-sr" x-show="copied" x-cloak>{{ __('filament-account::api_keys.use.copied') }}</span>
                </div>

                <pre class="fi-account-ak-code"><code>{{ $this->curlExample() }}</code></pre>
            </div>
        </x-filament-account::card>
    @endif

    <x-slot name="aside">
        <x-filament-account::summary :heading="__('filament-account::api_keys.aside.heading')">
            <x-filament-account::summary.item :label="__('filament-account::api_keys.aside.active')" :value="$counts['active']" />
            <x-filament-account::summary.item :label="__('filament-account::api_keys.aside.expiring')" :value="$counts['expiring']" />

            @if (\Filament\Account\Account::pageEnabled('webhooks'))
                <x-filament-account::summary.item :label="__('filament-account::api_keys.aside.webhooks')" :value="$counts['webhooks']" />
            @endif

            @if (\Filament\Account\Account::pageEnabled('mcp'))
                <x-filament-account::summary.item :label="__('filament-account::api_keys.aside.mcp')">
                    @if (filled($mcpUrl))
                        <x-filament::badge color="success" size="sm">{{ __('filament-account::api_keys.aside.mcp_on') }}</x-filament::badge>
                    @else
                        <x-filament::badge color="gray" size="sm">{{ __('filament-account::api_keys.aside.mcp_off') }}</x-filament::badge>
                    @endif
                </x-filament-account::summary.item>
            @endif
        </x-filament-account::summary>

        <x-filament-account::summary :heading="__('filament-account::api_keys.aside.practices')">
            <p>{{ __('filament-account::api_keys.aside.practice_1') }}</p>
            <p>{{ __('filament-account::api_keys.aside.practice_2') }}</p>
            <p>{{ __('filament-account::api_keys.aside.practice_3', ['days' => $warningDays]) }}</p>
        </x-filament-account::summary>
    </x-slot>
</x-filament-account::layout>
