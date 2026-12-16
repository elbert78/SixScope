{{--
    KPI card (160px) with corner illumination from the bottom-right and an optional sparkline (bottom-right, 40% x 58%).
    Props:
      title, subtitle (13px muted)
      value          string, or a named `value` slot for mixed formatting
      size           lg (28/34, default) | md (24/30) | sm (22/28): the value size
      period         separate muted 12px line under the change line, e.g. "vs previous close" or "Today"
      accent         green | orange | purple | blue
      points         chronological numbers for the sparkline (omitted when < 2)
      sparklineLabel short caption over the sparkline naming its period, e.g. "30 sessions"
      as             div | a | button;  href (for as="a", adds wire:navigate);  selected (accent outline + aria-pressed/aria-current)
    Default slot: the change line under the value, e.g. <x-change :value="$pct" />. When a sparkline shows, the value/change/period
    block is limited to the left 60% so labels never run under the line.
    Other attributes (data-*, wire:click, class) go on the root element.
    Usage: <x-kpi-card :title="$index->name" :value="Format::ratio($index->value)" size="md" :period="__('home.vs_previous_close')" accent="orange" :points="$closes" :sparkline-label="__('home.sessions', ['count' => 30])">...</x-kpi-card>
--}}
@props(['title' => null, 'subtitle' => null, 'value' => null, 'size' => 'lg', 'period' => null, 'accent' => 'green', 'points' => [], 'sparklineLabel' => null, 'as' => 'div', 'href' => null, 'selected' => false])

@php
    $accent = in_array($accent, ['green', 'orange', 'purple', 'blue'], true) ? $accent : 'green';
    $sparkColor = $accent === 'green' ? 'accent' : $accent;
    $tag = in_array($as, ['div', 'a', 'button'], true) ? $as : 'div';
    $classes = ['kpi-card kpi-card-'.$accent, 'kpi-card-interactive' => $tag !== 'div', 'kpi-card-selected' => $selected];
    $hasSparkline = count(array_filter(collect($points)->all(), fn ($point): bool => is_numeric($point))) >= 2;
@endphp

<{{ $tag }}
    {{ $attributes->class($classes) }}
    @if ($tag === 'a') href="{{ $href }}" wire:navigate @if ($selected) aria-current="true" @endif @endif
    @if ($tag === 'button') type="button" aria-pressed="{{ $selected ? 'true' : 'false' }}" @endif
    data-kpi-card
>
    @if ($hasSparkline)
        <x-sparkline :points="$points" :color="$sparkColor" class="kpi-sparkline" />
        @if (filled($sparklineLabel))
            <span class="pointer-events-none absolute right-3 bottom-[calc(58%+0.25rem)] z-[2] text-[11px] leading-4 font-medium text-subtle" data-kpi-sparkline-label>{{ $sparklineLabel }}</span>
        @endif
    @endif

    <span class="relative z-[2] flex min-h-0 flex-1 flex-col">
        @if (filled($title))
            <span class="block truncate text-[17px] leading-6 font-medium tracking-[-0.015em] text-primary">{{ $title }}</span>
        @endif
        @if (filled($subtitle))
            <span class="mt-0.5 block truncate text-[13px] leading-5 text-muted">{{ $subtitle }}</span>
        @endif
        <span @class(['mt-auto block pt-4', 'max-w-[60%]' => $hasSparkline])>
            <span @class(['kpi-value', 'kpi-value-md' => $size === 'md', 'kpi-value-sm' => $size === 'sm']) data-kpi-value>{{ $value }}</span>
            @if ($slot->isNotEmpty())
                <span class="mt-1 flex flex-wrap items-center gap-x-1.5 text-sm">{{ $slot }}</span>
            @endif
            @if (filled($period))
                <span class="mt-0.5 block truncate text-xs leading-[18px] text-muted" data-kpi-period>{{ $period }}</span>
            @endif
        </span>
    </span>
</{{ $tag }}>
