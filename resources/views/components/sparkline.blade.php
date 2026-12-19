{{--
    Inline SVG sparkline (viewBox 0 0 128 80, 1.75px stroke, 20% -> 0 gradient fill, glow on the line only).
    Stretches to its box: size it with classes. Renders nothing with fewer than 2 numeric points.
    Props: points (chronological list of numbers; nulls are skipped), color (accent|orange|purple|blue|pink|positive|negative|muted),
           fill (bool, default true), glow (bool, default true), label (optional accessible label; otherwise aria-hidden).
    Usage: <x-sparkline :points="$closes" color="orange" class="h-6 w-16" />
--}}
@props(['points' => [], 'color' => 'accent', 'fill' => true, 'glow' => true, 'label' => null])

@php
    $values = array_values(array_map('floatval', array_filter(
        is_iterable($points) ? collect($points)->all() : [],
        fn ($value): bool => is_numeric($value),
    )));
    $count = count($values);

    if ($count >= 2) {
        $min = min($values);
        $max = max($values);
        $span = ($max - $min) ?: 1.0;
        $coordinates = [];

        foreach ($values as $index => $value) {
            $x = round($index * 128 / ($count - 1), 2);
            $y = round(6 + (1 - ($value - $min) / $span) * 68, 2);
            $coordinates[] = $x.' '.$y;
        }

        $line = 'M'.implode(' L', $coordinates);
        $area = $line.' L128 80 L0 80 Z';
        $gradientId = 'spark-'.\Illuminate\Support\Str::random(8);
        $cssColor = match ($color) {
            'orange' => 'var(--color-chart-orange)',
            'purple' => 'var(--color-chart-purple)',
            'blue' => 'var(--color-chart-blue)',
            'pink' => 'var(--color-chart-pink)',
            'positive' => 'var(--color-positive)',
            'negative' => 'var(--color-negative)',
            'muted' => 'var(--color-muted)',
            default => 'var(--color-accent)',
        };
    }
@endphp

@if ($count >= 2)
    <svg
        {{ $attributes->class('block overflow-visible') }}
        viewBox="0 0 128 80"
        preserveAspectRatio="none"
        style="color: {{ $cssColor }}"
        @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif
        data-sparkline
    >
        @if ($fill)
            <defs>
                <linearGradient id="{{ $gradientId }}" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="currentColor" stop-opacity="0.2" />
                    <stop offset="1" stop-color="currentColor" stop-opacity="0" />
                </linearGradient>
            </defs>
            <path d="{{ $area }}" fill="url(#{{ $gradientId }})" stroke="none" />
        @endif
        <path
            d="{{ $line }}"
            fill="none"
            stroke="currentColor"
            stroke-width="1.75"
            stroke-linecap="round"
            stroke-linejoin="round"
            vector-effect="non-scaling-stroke"
            @if ($glow) style="filter: drop-shadow(0 0 4px color-mix(in srgb, currentColor 45%, transparent))" @endif
        />
    </svg>
@endif
