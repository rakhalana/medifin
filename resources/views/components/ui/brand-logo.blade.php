@props([
    'variant' => 'lockup',
    'height' => 26,
    'decorative' => false,
])

@php
    $variant = in_array($variant, ['lockup', 'mark', 'wordmark'], true) ? $variant : 'lockup';
    $viewBox = match ($variant) {
        'mark' => '0 0 96 96',
        'wordmark' => '0 0 286 72',
        default => '0 0 370 72',
    };

    $markM = 'M 16 26.5 L 21 21.5 L 27.5 21.5 L 27.5 29.8 C 29.1 23.4 33.1 20.4 38.2 20.4 C 44.3 20.4 48.2 24.4 49.6 31.2 C 51.8 23.8 56.3 20.4 62.4 20.4 C 70.8 20.4 76 27.2 76 37.8 L 76 48.5 L 64.5 48.5 L 64.5 38.4 C 64.5 33.1 61.9 29.8 58.3 29.8 C 54.5 29.8 52 33.2 52 38.6 L 52 75.5 L 40.5 75.5 L 40.5 38.4 C 40.5 33.1 38 29.8 34.3 29.8 C 30.4 29.8 27.5 33.3 27.5 38.8 L 27.5 75.5 L 16 75.5 Z';
    $reticle = 'M 80.88 68.05 A 11.00 11.00 0 0 1 73.10 75.83 L 71.80 71.00 A 6.00 6.00 0 0 0 76.05 66.75 Z M 67.40 75.83 A 11.00 11.00 0 0 1 59.62 68.05 L 64.45 66.75 A 6.00 6.00 0 0 0 68.70 71.00 Z M 59.62 62.35 A 11.00 11.00 0 0 1 67.40 54.57 L 68.70 59.40 A 6.00 6.00 0 0 0 64.45 63.65 Z M 73.10 54.57 A 11.00 11.00 0 0 1 80.88 62.35 L 76.05 63.65 A 6.00 6.00 0 0 0 71.80 59.40 Z M 67.35 65.20 A 2.90 2.90 0 1 0 73.15 65.20 A 2.90 2.90 0 1 0 67.35 65.20 Z';
    $wordmarkInk = 'M 2 25.8 L 5.8 22 L 11.4 22 L 11.4 29.2 C 12.9 23.5 16.4 20.8 20.9 20.8 C 26.4 20.8 29.9 24.4 31.1 30.4 C 33.1 23.8 37.1 20.8 42.8 20.8 C 50.8 20.8 58.2 27.8 58.2 38.8 L 58.2 66 L 48.8 66 L 48.8 39.2 C 48.8 33.4 45.8 29.1 41.6 29.1 C 37.4 29.1 34.6 33.4 34.6 39.2 L 34.6 66 L 25.2 66 L 25.2 39.2 C 25.2 33.4 22.2 29.1 18.0 29.1 C 13.8 29.1 11.4 33.4 11.4 39.2 L 11.4 66 L 2 66 Z M 105.8 57.96 C 99.07 67.4 86.71 69.99 77.1 63.96 C 67.49 57.93 63.7 45.22 68.3 34.44 C 72.9 23.67 84.43 18.28 95.05 21.93 C 105.68 25.58 112.02 37.11 109.76 48.68 L 76.28 48.68 C 77.81 54.31 81.95 58.34 86.86 59 C 91.77 59.67 96.56 56.85 99.11 51.78 Z M 100.78 41.8 C 99.86 34.39 94.55 28.9 88.28 28.9 C 82.02 28.9 76.7 34.39 75.79 41.8 Z M 153.99 29.5 L 152.99 29.5 L 152.99 7.8 L 156.79 4 L 162.29 4 L 162.29 66 L 152.99 66 L 152.99 58.5 L 153.99 58.5 C 151.69 64.76 146.1 67.2 137.55 67.2 C 126.54 67.2 117.61 56.81 117.61 44 C 117.61 31.19 126.54 20.8 137.55 20.8 C 146.1 20.8 151.69 23.24 153.99 29.5 Z M 152.99 44 C 152.99 35.66 147.15 28.9 139.95 28.9 C 132.75 28.9 126.91 35.66 126.91 44 C 126.91 52.34 132.75 59.1 139.95 59.1 C 147.15 59.1 152.99 52.34 152.99 44 Z M 170.9 22 H 180.2 V 66 H 170.9 Z M 170.9 5.2 H 180.2 V 14.0 H 170.9 Z M 190.6 66 L 190.6 17.8 C 190.6 10.18 196.33 4 203.4 4 L 209.7 4 L 206.9 11.78 L 205.1 11.78 C 202.23 11.78 199.9 14.79 199.9 18.5 L 199.9 66 Z M 186.9 22 H 191.1 V 29.61 H 186.9 Z M 202.6 22 H 209.2 L 206.8 29.61 H 202.6 Z M 229.4 22 H 238.7 V 66 H 229.4 Z M 229.4 5.2 H 238.7 V 14.0 H 229.4 Z M 246.9 22 L 255.3 22 L 255.3 29.2 C 256.7 23.2 260.7 20.8 266.3 20.8 C 275.9 20.8 283.6 29.4 283.6 40.2 L 283.6 66 L 274.3 66 L 274.3 40.2 C 274.3 33.9 270.3 28.9 265.3 28.9 C 260.3 28.9 256.2 33.9 256.2 40.2 L 256.2 66 L 246.9 66 Z';
    $wordmarkDot = 'M 208.60 60.00 A 6.00 6.00 0 1 0 220.60 60.00 A 6.00 6.00 0 1 0 208.60 60.00 Z';
@endphp

<svg
    {{ $attributes->merge(['class' => "mf-brand-svg mf-brand-svg--{$variant}"]) }}
    xmlns="http://www.w3.org/2000/svg"
    viewBox="{{ $viewBox }}"
    height="{{ $height }}"
    @if ($variant === 'mark') width="{{ $height }}" @endif
    fill="none"
    @if ($decorative)
        aria-hidden="true"
        focusable="false"
    @else
        role="img"
        aria-label="{{ __('app.brand') }}"
    @endif
>
    @if ($variant === 'mark')
        <rect class="mf-brand-svg__tile" x="1" y="1" width="94" height="94" rx="22" stroke-width="2" />
        <path class="mf-brand-svg__tile-ink" d="{{ $markM }}" fill-rule="evenodd" />
        <path class="mf-brand-svg__tile-accent" d="{{ $reticle }}" fill-rule="evenodd" />
    @elseif ($variant === 'wordmark')
        <path class="mf-brand-svg__ink" d="{{ $wordmarkInk }}" fill-rule="evenodd" />
        <path class="mf-brand-svg__accent" d="{{ $wordmarkDot }}" fill-rule="evenodd" />
    @else
        <g transform="translate(2 4) scale(0.666667)">
            <rect class="mf-brand-svg__tile" x="1" y="1" width="94" height="94" rx="22" stroke-width="2" />
            <path class="mf-brand-svg__tile-ink" d="{{ $markM }}" fill-rule="evenodd" />
            <path class="mf-brand-svg__tile-accent" d="{{ $reticle }}" fill-rule="evenodd" />
        </g>
        <g transform="translate(82 0)">
            <path class="mf-brand-svg__ink" d="{{ $wordmarkInk }}" fill-rule="evenodd" />
            <path class="mf-brand-svg__accent" d="{{ $wordmarkDot }}" fill-rule="evenodd" />
        </g>
    @endif
</svg>
