{{-- The "set up by hand" dialog. Needs $files (tab key => text). --}}
<div class="fi-account-mcp-dialog" x-data="{ tab: @js(array_key_first($files)) }">
    <div class="fi-account-mcp-tabs" role="tablist">
        @foreach ($files as $key => $text)
            <button
                type="button"
                role="tab"
                class="fi-account-mcp-tab"
                x-bind:class="{ 'fi-account-mcp-tab-active': tab === @js($key) }"
                x-on:click="tab = @js($key)"
            >
                {{ __('filament-account::mcp.manual.tabs.'.$key) }}
            </button>
        @endforeach
    </div>

    @foreach ($files as $key => $text)
        <div x-show="tab === @js($key)" @if (! $loop->first) x-cloak @endif>
            @if ($key === 'other')
                <p class="fi-account-help">{{ __('filament-account::mcp.manual.other_hint') }}</p>
            @endif

            @include('filament-account::pages.partials.mcp-code', ['code' => $text])
        </div>
    @endforeach

    <div class="fi-account-mcp-note">
        <x-filament::icon icon="heroicon-o-information-circle" class="fi-account-mcp-note-icon" />
        <span>{{ __('filament-account::mcp.manual.note') }}</span>
    </div>
</div>
