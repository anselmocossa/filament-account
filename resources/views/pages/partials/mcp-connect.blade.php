{{-- The dialog of one assistant. Needs $details (name, steps, code, language, link). --}}
<div class="fi-account-mcp-dialog">
    <div>
        <div class="fi-account-mcp-label">{{ __('filament-account::mcp.connect.steps') }}</div>
        <ol class="fi-account-mcp-steps">
            @foreach ($details['steps'] as $step)
                <li>{{ $step }}</li>
            @endforeach
        </ol>
    </div>

    @if (filled($details['link']))
        <div>
            <x-filament::button tag="a" :href="$details['link']" icon="heroicon-o-arrow-top-right-on-square">
                {{ __('filament-account::mcp.connect.open', ['client' => $details['name']]) }}
            </x-filament::button>
        </div>
    @endif

    <div>
        <div class="fi-account-mcp-label">{{ __('filament-account::mcp.connect.config') }}</div>
        @include('filament-account::pages.partials.mcp-code', ['code' => $details['code']])
    </div>
</div>
