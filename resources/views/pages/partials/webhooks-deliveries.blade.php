{{--
    The deliveries of one webhook, in the slide-over: tabs (all / failed), a
    line for each, the one opened shows the request and the response.
--}}
@php
    $retries = (int) \Filament\Account\Account::option('webhooks.retries', 8);
    $opened = $items->firstWhere('uuid', $page->openDelivery);
@endphp

<div class="fi-account-wh-deliveries">
    <div class="fi-account-wh-tabs" role="tablist">
        <button
            type="button"
            role="tab"
            @class(['fi-account-wh-tab', 'fi-active' => $page->deliveryFilter === 'all'])
            wire:click="setDeliveryFilter('all')"
        >
            {{ __('filament-account::webhooks.deliveries.all') }}
            <span class="fi-account-wh-count">{{ $page->decimal($all, 0) }}</span>
        </button>
        <button
            type="button"
            role="tab"
            @class(['fi-account-wh-tab', 'fi-active' => $page->deliveryFilter === 'failed'])
            wire:click="setDeliveryFilter('failed')"
        >
            {{ __('filament-account::webhooks.deliveries.failed') }}
            <span class="fi-account-wh-count">{{ $page->decimal($failed, 0) }}</span>
        </button>
    </div>

    @if ($items->isEmpty())
        @if ($page->deliveryFilter === 'failed')
            <x-filament-account::empty
                icon="heroicon-o-check-circle"
                :heading="__('filament-account::webhooks.deliveries.empty_failed')"
            />
        @else
            <x-filament-account::empty
                icon="heroicon-o-bolt"
                :heading="__('filament-account::webhooks.deliveries.empty_heading')"
                :description="__('filament-account::webhooks.deliveries.empty_description')"
            />
        @endif
    @else
        <div class="fi-account-wh-list">
            @foreach ($items as $delivery)
                @php
                    $isOpen = $delivery->uuid === $page->openDelivery;
                    $tone = $delivery->status === 'delivered' ? 'ok' : ($delivery->status === 'failed' || $delivery->response_status !== null ? 'fail' : 'idle');
                    $created = $delivery->created_at;
                @endphp

                <div class="fi-account-wh-item" wire:key="delivery-{{ $delivery->uuid }}">
                    <button
                        type="button"
                        @class(['fi-account-wh-line', 'fi-open' => $isOpen])
                        wire:click="toggleDelivery('{{ $delivery->uuid }}')"
                        aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                    >
                        <span class="fi-account-wh-status fi-account-wh-status-{{ $tone }}">
                            <i></i>{{ $delivery->response_status ?? ($delivery->status === 'pending' ? __('filament-account::webhooks.deliveries.pending') : '...') }}
                        </span>
                        <span class="fi-account-wh-event fi-account-mono">
                            {{ $delivery->event }}
                            @if ($delivery->is_test)
                                <span class="fi-account-muted">({{ __('filament-account::webhooks.deliveries.test_tag') }})</span>
                            @endif
                        </span>
                        <span class="fi-account-wh-meta fi-account-muted">
                            @if ($delivery->attempts > 1)
                                {{ __('filament-account::webhooks.deliveries.attempts', ['count' => $delivery->attempts]) }}
                            @else
                                {{ $page->duration($delivery->duration_ms) }}
                            @endif
                        </span>
                        <span class="fi-account-wh-time fi-account-muted">
                            @if ($created->isToday())
                                {{ $created->format('H:i') }}
                            @elseif ($created->isYesterday())
                                {{ __('filament-account::account.time.yesterday_at', ['time' => $created->format('H:i')]) }}
                            @else
                                {{ $created->format('d/m/Y') }}
                            @endif
                        </span>
                    </button>

                    @if ($isOpen)
                        <div class="fi-account-wh-detail">
                            <div class="fi-account-wh-detail-label">{{ __('filament-account::webhooks.deliveries.request') }}</div>
                            <pre class="fi-account-wh-code"><code>{{ $page->requestText($webhook, $delivery) }}</code></pre>

                            <div class="fi-account-wh-detail-label">{{ __('filament-account::webhooks.deliveries.response') }}</div>
                            <pre class="fi-account-wh-code"><code>{{ $page->responseText($delivery) }}</code></pre>

                            @if ($delivery->status === 'pending' && $delivery->next_attempt_at)
                                <p class="fi-account-help">
                                    {{ __('filament-account::webhooks.deliveries.next', [
                                        'time' => $delivery->next_attempt_at->format('H:i'),
                                        'attempt' => $delivery->attempts + 1,
                                        'total' => $retries,
                                    ]) }}
                                </p>
                            @elseif ($delivery->status === 'failed' && $delivery->attempts > 1)
                                <p class="fi-account-help">
                                    {{ __('filament-account::webhooks.deliveries.failed_final', ['total' => $delivery->attempts]) }}
                                </p>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <div class="fi-account-wh-footer">
        <x-filament::button
            color="gray"
            icon="heroicon-o-paper-airplane"
            wire:click="testWebhook({{ $webhook->getKey() }})"
        >
            {{ __('filament-account::webhooks.deliveries.test') }}
        </x-filament::button>

        <x-filament::button
            icon="heroicon-o-arrow-path"
            :disabled="$opened === null"
            wire:click="resendDelivery('{{ $opened?->uuid }}')"
        >
            {{ __('filament-account::webhooks.deliveries.resend') }}
        </x-filament::button>
    </div>
</div>
