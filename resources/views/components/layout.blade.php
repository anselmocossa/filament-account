{{--
    The frame of an account page: cards in the middle, the summary (slot
    "aside") on the right, below the cards on small screens.
    style: the page's own stylesheet (resources/css/{style}.css).
--}}
@props([
    'style' => null,
    'wide' => false,
])

<x-filament-panels::page>
    @if (filled($style))
        <link
            rel="stylesheet"
            href="{{ \Filament\Support\Facades\FilamentAsset::getStyleHref('filament-account-'.$style, \Filament\Account\AccountServiceProvider::PACKAGE) }}"
            data-navigate-track
        />
    @endif

    <div @class(['fi-account', 'fi-account-wide' => $wide || ! isset($aside)])>
        <div class="fi-account-main">
            {{ $slot }}
        </div>

        @isset($aside)
            <aside class="fi-account-aside">
                {{ $aside }}
            </aside>
        @endisset
    </div>
</x-filament-panels::page>
