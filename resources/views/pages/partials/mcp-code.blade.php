{{-- A block of configuration with a copy button. Needs $code. --}}
<div class="fi-account-mcp-code" x-data="{ copied: false }">
    <pre class="fi-account-mcp-pre">{{ $code }}</pre>

    <x-filament::button
        color="gray"
        size="sm"
        icon="heroicon-o-clipboard-document"
        x-on:click="window.navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($code) }}); copied = true; setTimeout(() => copied = false, 2000)"
    >
        <span x-show="! copied">{{ __('filament-account::mcp.copy') }}</span>
        <span x-show="copied" x-cloak>{{ __('filament-account::mcp.copied') }}</span>
    </x-filament::button>
</div>
