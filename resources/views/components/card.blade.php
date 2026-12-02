{{--
    A card of an account page, on Filament's section so any theme styles it.
    Slots: actions (right of the heading), footer (help on the left, buttons
    on the right). flush: no padding, for lists of rows and tables.
--}}
@props([
    'heading' => null,
    'description' => null,
    'flush' => false,
])

<x-filament::section
    :heading="$heading"
    :description="$description"
    :has-content-el="! $flush"
    :attributes="\Filament\Support\prepare_inherited_attributes($attributes)->class(['fi-account-card', 'fi-account-card-flush' => $flush])"
>
    @isset($actions)
        <x-slot name="afterHeader">
            <div class="fi-account-card-actions">{{ $actions }}</div>
        </x-slot>
    @endisset

    {{ $slot }}

    @isset($footer)
        <x-slot name="footer">
            <div class="fi-account-card-footer">{{ $footer }}</div>
        </x-slot>
    @endisset
</x-filament::section>
