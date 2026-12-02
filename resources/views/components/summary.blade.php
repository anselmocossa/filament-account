{{-- A card of the right-hand column: a heading and label / value lines. --}}
@props([
    'heading' => null,
])

<div {{ $attributes->class(['fi-account-summary']) }}>
    @if (filled($heading))
        <h3 class="fi-account-summary-heading">{{ $heading }}</h3>
    @endif

    <div class="fi-account-summary-body">
        {{ $slot }}
    </div>
</div>
