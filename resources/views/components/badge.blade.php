{{-- Small status badge. Usage: <x-badge tone="accent">LQ45</x-badge>. Tones: accent, positive, negative, warning, muted. --}}
@props(['tone' => 'muted'])

<span {{ $attributes->class([
    'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold',
    'border-accent/40 bg-accent/10 text-accent' => $tone === 'accent',
    'border-positive/40 bg-positive/10 text-positive' => $tone === 'positive',
    'border-negative/40 bg-negative/10 text-negative' => $tone === 'negative',
    'border-warning/40 bg-warning/10 text-warning' => $tone === 'warning',
    'border-line-strong bg-navy-800 text-muted' => $tone === 'muted',
]) }}>{{ $slot }}</span>
