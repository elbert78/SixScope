{{--
    Tinted square tile holding a ticker's initials or an icon (decorative; aria-hidden).
    Props: ticker (uses its first 2 letters; colour is stable per ticker unless `color` is given), initials, icon (x-icon name),
           initials are always cut to 2 characters,
           color (green|orange|purple|blue|pink|warning|neutral; default neutral, or derived from ticker), size (sm = 28px | lg = 40px).
    Usage: <x-icon-tile :ticker="$stock->ticker" />, <x-icon-tile icon="calendar" color="purple" size="lg" />
--}}
@props(['ticker' => null, 'initials' => null, 'icon' => null, 'color' => null, 'size' => 'sm'])

@php
    $palette = ['green', 'orange', 'purple', 'blue'];
    $tone = $color ?? ($ticker ? $palette[crc32((string) $ticker) % count($palette)] : 'neutral');
    $text = \Illuminate\Support\Str::substr((string) ($initials ?? $ticker ?? ''), 0, 2);
@endphp

<span {{ $attributes->class(['icon-tile', 'icon-tile-'.$tone, 'icon-tile-lg' => $size === 'lg']) }} aria-hidden="true">
    @if ($icon)
        <x-icon :name="$icon" @class(['size-4' => $size !== 'lg', 'size-5' => $size === 'lg']) />
    @else
        {{ $text }}
    @endif
</span>
