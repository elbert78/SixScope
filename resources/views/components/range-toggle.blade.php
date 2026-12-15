{{-- Pill segmented range toggle (DES-4). Usage: <x-range-toggle :ranges="$chart['availability']" :active="$chart['active']" /> --}}
@props(['ranges', 'active', 'action' => 'setRange'])

<div {{ $attributes->class('inline-flex gap-1 rounded-full border border-navy-700 bg-navy-950 p-1') }} role="group" aria-label="{{ __('common.chart_range') }}">
    @foreach ($ranges as $rangeKey => $available)
        <button
            type="button"
            wire:click="{{ $action }}('{{ $rangeKey }}')"
            @disabled(! $available)
            @if (! $available) title="{{ __('common.range_unavailable') }}" @endif
            @if ($active === $rangeKey) aria-pressed="true" @else aria-pressed="false" @endif
            @class([
                'rounded-full px-3.5 py-1 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-40',
                'bg-accent text-navy-950' => $active === $rangeKey,
                'text-muted hover:text-white' => $active !== $rangeKey,
            ])
        >{{ $rangeKey }}</button>
    @endforeach
</div>
