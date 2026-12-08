@props([
    'variant' => 'lockup',
    'size' => 'md',
    'decorative' => false,
])

@php
    $height = match ($size) {
        'sm' => 22,
        'lg' => 30,
        default => 26,
    };
@endphp

<x-ui.brand-logo :variant="$variant" :height="$height" :decorative="$decorative" {{ $attributes }} />
