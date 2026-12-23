@props([
    'type' => 'submit',
    'loading' => false,
    'target' => null,
    'variant' => 'primary',
    'size' => 'md',
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'clc-btn--secondary',
        'danger' => 'clc-btn--danger',
        'soft' => 'clc-btn--soft',
        'pill' => 'clc-btn--pill',
        default => 'clc-btn--primary',
    };
    $sizeClass = $size === 'sm' ? 'clc-btn--sm' : 'clc-btn--md';
    $livewireTarget = $target ?? $attributes->wire('click')->value();
@endphp

<button
    type="{{ $type }}"
    @disabled($loading)
    data-async-btn
    @if($livewireTarget)
        wire:loading.attr="disabled"
        wire:loading.class="is-loading"
        wire:target="{{ $livewireTarget }}"
    @endif
    {{ $attributes->class([
        'clc-action-btn',
        $variantClass,
        $sizeClass,
        'is-loading' => $loading,
    ]) }}
>
    <span class="clc-action-btn__label">{{ $slot }}</span>
    <span class="clc-action-btn__spinner" aria-hidden="true"></span>
</button>
