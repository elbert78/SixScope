{{--
    Small status badge: 22px, 6px radius, 10% tint fill, 24% matching border.
    Tones: accent, positive, negative, warning, muted, orange, purple, blue. `dot` adds a 5px glowing dot.
    Usage: <x-badge tone="accent">LQ45</x-badge>, <x-badge tone="accent" dot>3</x-badge>
--}}
@props(['tone' => 'muted', 'dot' => false])

<span {{ $attributes->class([
    'inline-flex h-[22px] items-center gap-1.5 rounded-chip border px-2 text-xs font-medium whitespace-nowrap',
    'border-accent/25 bg-accent/10 text-accent' => $tone === 'accent',
    'border-positive/25 bg-positive/10 text-positive' => $tone === 'positive',
    'border-negative/25 bg-negative/10 text-negative' => $tone === 'negative',
    'border-warning/25 bg-warning/10 text-warning' => $tone === 'warning',
    'border-chart-orange/25 bg-chart-orange/10 text-chart-orange' => $tone === 'orange',
    'border-chart-purple/25 bg-chart-purple/10 text-chart-purple' => $tone === 'purple',
    'border-chart-blue/25 bg-chart-blue/10 text-chart-blue' => $tone === 'blue',
    'border-line-strong bg-raised text-muted' => $tone === 'muted',
]) }}>@if ($dot)<span class="glow-dot" aria-hidden="true"></span>@endif{{ $slot }}</span>