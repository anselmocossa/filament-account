@props([
    'label' => null,
    'value' => null,
])

<div {{ $attributes->class(['fi-account-kv']) }}>
    <span class="fi-account-kv-label">{{ $label }}</span>
    <span class="fi-account-kv-value">{{ $value ?? $slot }}</span>
</div>
