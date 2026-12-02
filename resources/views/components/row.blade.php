{{--
    One line of a list: icon, heading with badges, description, actions.
    heading and description are props or slots; slots: badges, actions.
--}}
@props([
    'icon' => null,
    'heading' => null,
    'description' => null,
    'tone' => null,
])

<div {{ $attributes->class(['fi-account-row', "fi-account-row-{$tone}" => filled($tone)]) }}>
    @if (filled($icon))
        <span class="fi-account-row-icon">
            {{ \Filament\Support\generate_icon_html($icon) }}
        </span>
    @endif

    <div class="fi-account-row-text">
        <div class="fi-account-row-heading">
            <span>{{ $heading }}</span>
            {{ $badges ?? '' }}
        </div>

        @if (filled((string) $description))
            <div class="fi-account-row-description">{{ $description }}</div>
        @endif

        {{ $slot }}
    </div>

    @isset($actions)
        <div class="fi-account-row-actions">{{ $actions }}</div>
    @endisset
</div>
