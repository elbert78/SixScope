@use('App\Support\Format')
@php
    $ratios = $stock->ratios;
    $freeFloat = $ratios?->shares_outstanding && $ratios->float_shares !== null
        ? $ratios->float_shares / $ratios->shares_outstanding * 100
        : null;

    /** Each share as a horizontal bar; series colours only tell the rows apart. */
    $bars = [
        ['key' => 'insiders', 'value' => $ownership?->insiders_pct, 'fill' => 'bg-chart-orange'],
        ['key' => 'institutions', 'value' => $ownership?->institutions_pct, 'fill' => 'bg-chart-purple'],
        ['key' => 'institutions_float', 'value' => $ownership?->institutions_float_pct, 'fill' => 'bg-chart-blue'],
        ['key' => 'free_float', 'value' => $freeFloat, 'fill' => 'bg-accent'],
    ];
@endphp

<div class="grid grid-cols-[minmax(0,1fr)_360px] items-start gap-5">
    <x-card :title="__('stock.ownership.title')" :subtitle="$ownership?->as_of ? __('stock.ratios_as_of', ['date' => Format::date($ownership->as_of)]) : __('stock.ownership.subtitle')" data-card="ownership">
        <div class="divide-y divide-line/70">
            @foreach ($bars as $bar)
                <div class="grid grid-cols-[200px_minmax(0,1fr)_76px] items-center gap-5 py-3.5 first:pt-1" data-ownership="{{ $bar['key'] }}">
                    <span class="text-[13px] leading-5 text-muted">{{ __('stock.ownership.'.$bar['key']) }}</span>
                    <div
                        @class([
                            'h-2.5 overflow-hidden rounded-full',
                            'bg-navy-700' => $bar['value'] !== null,
                            'border border-dashed border-line-strong' => $bar['value'] === null,
                        ])
                        role="img"
                        aria-label="{{ __('stock.ownership.'.$bar['key']).' '.Format::percent($bar['value']) }}"
                    >
                        @if ($bar['value'] !== null)
                            <div class="h-full rounded-full {{ $bar['fill'] }}" style="width: {{ round(max(0, min(100, $bar['value'])), 2) }}%"></div>
                        @endif
                    </div>
                    <span @class(['cell-num text-sm', 'font-semibold text-primary' => $bar['value'] !== null, 'font-medium text-subtle' => $bar['value'] === null])>
                        {{ Format::percent($bar['value']) }}
                    </span>
                </div>
            @endforeach

            <div class="grid grid-cols-[200px_minmax(0,1fr)_76px] items-center gap-5 pt-3.5" data-ownership="institutions_count">
                <span class="text-[13px] leading-5 text-muted">{{ __('stock.ownership.institutions_count') }}</span>
                <span aria-hidden="true"></span>
                <span @class(['cell-num text-sm', 'font-semibold text-primary' => $ownership?->institutions_count !== null, 'font-medium text-subtle' => $ownership?->institutions_count === null])>
                    {{ $ownership?->institutions_count === null ? Format::NA : Format::number((float) $ownership->institutions_count) }}
                </span>
            </div>
        </div>
    </x-card>

    <x-card :title="__('stock.ownership.pending_title')" :subtitle="__('ratios.pending_source').': '.__('stock.ownership.pending_note')" data-pending="ownership">
        <ul class="space-y-2">
            @foreach (['holders' => 'user', 'foreign' => 'globe', 'ksei' => 'chart-pie'] as $pending => $icon)
                <li class="flex items-center gap-3 rounded-control border border-dashed border-line-strong px-3 py-2.5 text-[13px] text-muted" title="{{ __('ratios.pending_source_hint') }}">
                    <x-icon-tile :icon="$icon" />
                    <span class="min-w-0 flex-1">{{ __('stock.ownership.pending_'.$pending) }}</span>
                    <span class="text-xs text-subtle">{{ Format::NA }}</span>
                </li>
            @endforeach
        </ul>
    </x-card>
</div>
