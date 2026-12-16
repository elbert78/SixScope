{{-- Pill segmented range toggle (DES-4): 34px outer, 3px inner padding, 28px segments. Usage: <x-range-toggle :ranges="$chart['availability']" :active="$chart['active']" /> --}}
@props(['ranges', 'active', 'action' => 'setRange'])

<div {{ $attributes->class('inline-flex h-[34px] items-center gap-0.5 rounded-full border border-line bg-navy-950 p-[3px]') }} role="group" aria-label="{{ __('common.chart_range') }}">
    @foreach ($ranges as $rangeKey => $available)
        <button
            type="button"
            wire:click="{{ $action }}('{{ $rangeKey }}')"
            @disabled(! $available)
            @if (! $available) title="{{ __('common.range_unavailable') }}" @endif
            @if ($active === $rangeKey) aria-pressed="true" @else aria-pressed="false" @endif
            @class([
                'inline-flex h-7 min-w-9 items-center justify-center rounded-full px-2.5 text-xs font-semibold transition focus-ring disabled:cursor-not-allowed disabled:opacity-40',
                'bg-accent text-navy-950 shadow-[0_0_12px_var(--color-glow-green)]' => $active === $rangeKey,
                'text-muted hover:text-primary' => $active !== $rangeKey,
            ])
        >{{ $rangeKey }}</button>
    @endforeach
</div>
