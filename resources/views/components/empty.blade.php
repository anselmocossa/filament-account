{{-- An empty list says what is missing and offers the right action (slot). --}}
@props([
    'icon' => 'heroicon-o-inbox',
    'heading' => null,
    'description' => null,
])

<div {{ $attributes->class(['fi-account-empty']) }}>
    <span class="fi-account-empty-icon">{{ \Filament\Support\generate_icon_html($icon) }}</span>
    <h4 class="fi-account-empty-heading">{{ $heading }}</h4>

    @if (filled($description))
        <p class="fi-account-empty-description">{{ $description }}</p>
    @endif

    @if (! \Filament\Support\is_slot_empty($slot))
        <div class="fi-account-empty-actions">{{ $slot }}</div>
    @endif
</div>
