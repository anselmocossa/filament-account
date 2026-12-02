{{-- The key, shown once: with a copy button, a warning and what it can do. --}}
<div class="fi-account-key-created" x-data="{ copied: false }">
    <div class="fi-account-ak-copy">
        <code class="fi-account-ak-copy-value fi-account-mono" data-key>{{ $plain }}</code>

        <x-filament::button
            color="primary"
            icon="heroicon-o-clipboard-document"
            x-on:click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($plain) }}); copied = true; setTimeout(() => copied = false, 2000)"
        >
            <span x-show="! copied">{{ __('filament-account::account.actions.copy') }}</span>
            <span x-show="copied" x-cloak>{{ __('filament-account::account.actions.copied') }}</span>
        </x-filament::button>
    </div>

    <div class="fi-account-ak-callout">
        <x-filament::icon icon="heroicon-o-exclamation-triangle" />
        <span>{{ __('filament-account::api_keys.created.warning') }}</span>
    </div>

    <div class="fi-account-key-details">
        <x-filament-account::summary.item :label="__('filament-account::api_keys.created.name')" :value="$name" />
        <x-filament-account::summary.item :label="__('filament-account::api_keys.created.validity')" :value="$validity" />
        <x-filament-account::summary.item :label="__('filament-account::api_keys.created.permissions')" :value="$permissions" />
    </div>
</div>
