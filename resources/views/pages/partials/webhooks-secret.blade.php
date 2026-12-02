{{-- The signing secret, with a copy button. --}}
<div class="fi-account-wh-secret" x-data="{ copied: false }">
    <div class="fi-account-wh-copy">
        <code class="fi-account-wh-copy-value fi-account-mono">{{ $secret }}</code>

        <x-filament::button
            color="gray"
            icon="heroicon-o-clipboard-document"
            x-on:click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($secret) }}); copied = true; setTimeout(() => copied = false, 2000)"
        >
            <span x-show="! copied">{{ __('filament-account::webhooks.secret_modal.copy') }}</span>
            <span x-show="copied" x-cloak>{{ __('filament-account::account.actions.copied') }}</span>
        </x-filament::button>
    </div>
</div>
