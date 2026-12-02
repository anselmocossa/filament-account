@php
    $rows = $this->rows();
    $stats = $this->stats();
    $groups = $this->availableEvents();
    $limit = \Filament\Account\Pages\Webhooks::limit();
    $retries = (int) \Filament\Account\Account::option('webhooks.retries', 8);
    $pauseAfter = (int) \Filament\Account\Account::option('webhooks.pause_after', 15);
    $sourceIps = array_values(array_filter((array) \Filament\Account\Account::option('webhooks.source_ips', [])));
    $docsUrl = \Filament\Account\Account::option('webhooks.docs_url');
    $signature = \Filament\Account\Webhooks\WebhookSender::header('Signature');
    $sampleEvent = collect($groups)->flatMap(fn ($events) => array_keys($events))->first() ?? 'sale.paid';
@endphp

<x-filament-account::layout style="webhooks">
    <x-filament-account::card
        :heading="__('filament-account::webhooks.heading')"
        :description="__('filament-account::webhooks.description', ['brand' => \Filament\Account\Account::brand()])"
        flush
    >
        <x-slot name="actions">
            {{ $this->addWebhookAction }}
        </x-slot>

        @if ($rows === [])
            <x-filament-account::empty
                icon="heroicon-o-bolt"
                :heading="__('filament-account::webhooks.empty.heading')"
                :description="__('filament-account::webhooks.empty.description')"
            >
                {{ $this->addWebhookAction }}
            </x-filament-account::empty>
        @else
            <x-filament-account::rows>
                @foreach ($rows as $row)
                    <x-filament-account::row icon="heroicon-o-bolt" wire:key="webhook-{{ $row['id'] }}">
                        <x-slot name="heading">
                            <span class="fi-account-mono fi-account-wh-url">{{ $row['url'] }}</span>
                        </x-slot>

                        <x-slot name="badges">
                            @if ($row['active'])
                                <x-filament::badge color="success" size="sm" icon="heroicon-m-check-circle">{{ __('filament-account::webhooks.status.active') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="warning" size="sm" icon="heroicon-m-pause-circle">{{ __('filament-account::webhooks.status.paused') }}</x-filament::badge>
                            @endif
                        </x-slot>

                        <div class="fi-account-row-description">
                            @if (filled($row['description']))
                                <span class="fi-account-wh-desc">{{ $row['description'] }}</span>
                                <span>&middot;</span>
                            @endif
                            {{ $row['summary'] }} &middot; {{ $row['note'] }}
                            @if ($row['has_delivery'])
                                <span @class(['fi-account-wh-status', 'fi-account-wh-status-ok' => $row['status'] !== null && $row['status'] < 300, 'fi-account-wh-status-fail' => $row['status'] === null || $row['status'] >= 300])>
                                    <i></i>{{ $row['status'] ?? '...' }}
                                </span>
                            @endif
                        </div>

                        <x-slot name="actions">
                            @if ($row['active'])
                                <x-filament::button
                                    color="gray"
                                    size="sm"
                                    wire:click="mountAction('deliveries', { id: {{ $row['id'] }} })"
                                >
                                    {{ __('filament-account::webhooks.actions.deliveries') }}
                                </x-filament::button>
                            @else
                                <x-filament::button
                                    color="gray"
                                    size="sm"
                                    icon="heroicon-m-play"
                                    wire:click="resumeWebhook({{ $row['id'] }})"
                                >
                                    {{ __('filament-account::webhooks.actions.resume') }}
                                </x-filament::button>
                            @endif

                            <x-filament::dropdown placement="bottom-end">
                                <x-slot name="trigger">
                                    <x-filament::icon-button
                                        icon="heroicon-m-ellipsis-horizontal"
                                        :label="__('filament-account::webhooks.actions.more')"
                                    />
                                </x-slot>

                                <x-filament::dropdown.list>
                                    @unless ($row['active'])
                                        <x-filament::dropdown.list.item
                                            icon="heroicon-m-queue-list"
                                            wire:click="mountAction('deliveries', { id: {{ $row['id'] }} })"
                                        >
                                            {{ __('filament-account::webhooks.actions.deliveries') }}
                                        </x-filament::dropdown.list.item>
                                    @endunless
                                    <x-filament::dropdown.list.item
                                        icon="heroicon-m-pencil-square"
                                        wire:click="mountAction('editWebhook', { id: {{ $row['id'] }} })"
                                    >
                                        {{ __('filament-account::webhooks.actions.edit') }}
                                    </x-filament::dropdown.list.item>
                                    <x-filament::dropdown.list.item
                                        icon="heroicon-m-paper-airplane"
                                        wire:click="testWebhook({{ $row['id'] }})"
                                    >
                                        {{ __('filament-account::webhooks.actions.test') }}
                                    </x-filament::dropdown.list.item>
                                    <x-filament::dropdown.list.item
                                        icon="heroicon-m-key"
                                        wire:click="mountAction('revealSecret', { id: {{ $row['id'] }} })"
                                    >
                                        {{ __('filament-account::webhooks.actions.secret') }}
                                    </x-filament::dropdown.list.item>
                                    <x-filament::dropdown.list.item
                                        icon="heroicon-m-arrow-path"
                                        wire:click="mountAction('regenerateSecret', { id: {{ $row['id'] }} })"
                                    >
                                        {{ __('filament-account::webhooks.actions.regenerate') }}
                                    </x-filament::dropdown.list.item>
                                    @if ($row['active'])
                                        <x-filament::dropdown.list.item
                                            icon="heroicon-m-pause"
                                            wire:click="pauseWebhook({{ $row['id'] }})"
                                        >
                                            {{ __('filament-account::webhooks.actions.pause') }}
                                        </x-filament::dropdown.list.item>
                                    @endif
                                    <x-filament::dropdown.list.item
                                        icon="heroicon-m-trash"
                                        color="danger"
                                        wire:click="mountAction('deleteWebhook', { id: {{ $row['id'] }} })"
                                    >
                                        {{ __('filament-account::webhooks.actions.delete') }}
                                    </x-filament::dropdown.list.item>
                                </x-filament::dropdown.list>
                            </x-filament::dropdown>
                        </x-slot>
                    </x-filament-account::row>
                @endforeach
            </x-filament-account::rows>

            <x-slot name="footer">
                <span class="fi-account-help">
                    {{ __('filament-account::webhooks.footer', ['retries' => $retries, 'pause' => $pauseAfter]) }}
                </span>
            </x-slot>
        @endif
    </x-filament-account::card>

    <x-filament-account::card
        :heading="__('filament-account::webhooks.events.heading')"
        :description="__('filament-account::webhooks.events.description')"
    >
        @if ($groups === [])
            <p class="fi-account-help">{{ __('filament-account::webhooks.events.empty') }}</p>
        @else
            <div class="fi-account-wh-events">
                @foreach ($groups as $group => $events)
                    <div class="fi-account-wh-group">
                        <div class="fi-account-wh-group-label">{{ $group }}</div>
                        <div class="fi-account-wh-chips">
                            @foreach ($events as $event => $label)
                                <code class="fi-account-wh-chip fi-account-mono" title="{{ $label }}">{{ $event }}</code>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament-account::card>

    <x-filament-account::card
        :heading="__('filament-account::webhooks.verify.heading')"
        :description="__('filament-account::webhooks.verify.description', ['header' => $signature])"
    >
        @if (filled($docsUrl))
            <x-slot name="actions">
                <x-filament::button color="gray" tag="a" :href="$docsUrl" target="_blank" icon="heroicon-o-book-open">
                    {{ __('filament-account::webhooks.verify.documentation') }}
                </x-filament::button>
            </x-slot>
        @endif

        <div class="fi-account-stack">
            <pre class="fi-account-wh-code"><code>POST {{ __('filament-account::webhooks.verify.path') }}
{{ \Filament\Account\Webhooks\WebhookSender::header('Event') }}: {{ $sampleEvent }}
{{ \Filament\Account\Webhooks\WebhookSender::header('Delivery') }}: 01JEB7Q4X9M2
{{ $signature }}: t=1764667915,v1=5f2c…a91e</code></pre>

            <pre class="fi-account-wh-code"><code>$esperada = hash_hmac('sha256', $timestamp.'.'.$corpo, $segredo);

if (! hash_equals($esperada, $assinatura)) {
    abort(401);
}</code></pre>
        </div>
    </x-filament-account::card>

    <x-slot name="aside">
        <x-filament-account::summary :heading="__('filament-account::webhooks.aside.heading')">
            <x-filament-account::summary.item :label="__('filament-account::webhooks.aside.deliveries')" :value="$this->decimal($stats['total'], 0)" />
            <x-filament-account::summary.item
                :label="__('filament-account::webhooks.aside.success')"
                :value="$stats['success'] === null ? __('filament-account::webhooks.aside.no_data') : $this->decimal($stats['success']).' %'"
            />
            <x-filament-account::summary.item :label="__('filament-account::webhooks.aside.failed')" :value="$this->decimal($stats['failed'], 0)" />
            <x-filament-account::summary.item
                :label="__('filament-account::webhooks.aside.average')"
                :value="$stats['average'] === null ? __('filament-account::webhooks.aside.no_data') : $stats['average'].' ms'"
            />
        </x-filament-account::summary>

        @if ($sourceIps !== [])
            <x-filament-account::summary :heading="__('filament-account::webhooks.aside.firewall')">
                <p>{{ trans_choice('filament-account::webhooks.aside.firewall_text', count($sourceIps)) }}</p>
                <div class="fi-account-wh-chips">
                    @foreach ($sourceIps as $ip)
                        <code class="fi-account-wh-chip fi-account-mono">{{ $ip }}</code>
                    @endforeach
                </div>
            </x-filament-account::summary>
        @endif
    </x-slot>
</x-filament-account::layout>
