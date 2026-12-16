@use('App\Support\Format')
{{--
    Price chart body (CHART-1..4): range summary + toggle above the plot; footer with the time of the last intraday point,
    or the first and last trading dates for daily / weekly ranges, and the previous close (points for an index, Rupiah for a stock).
    Plot height: set --plot-height on any ancestor (e.g. class="[--plot-height:248px]"; default 272px), or mount with `grow`
    to fill a taller parent (min 240px; the parent must be a flex column with a definite height).
--}}
<div data-price-chart @class(['flex h-full min-h-0 flex-col' => $grow])>
    @if (! $chart['hasData'])
        <x-empty-state icon="chart-bar" compact>{{ __('chart.no_data') }}</x-empty-state>
    @else
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-muted">
                {{ __('chart.range_change', ['range' => $chart['active'] ?? __('chart.all_data')]) }}
                <x-change :value="$chart['change']" class="font-semibold" />
            </p>
            <x-range-toggle :ranges="$chart['availability']" :active="$chart['active']" />
        </div>

        <div
            wire:ignore
            x-data="priceChart(@js($chart['payload']))"
            data-presentation="{{ $presentation }}"
            @chart-data.window="$event.detail.id === @js($this->getId()) && update($event.detail.chart)"
            @class(['plot', 'plot-grow' => $grow])
            data-plot
        >
            <canvas x-ref="canvas" role="img" aria-label="{{ __('chart.label', ['name' => $subjectLabel]) }}"></canvas>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-t border-line pt-3 text-xs text-subtle tabular-nums" data-chart-as-of>
            @if ($chart['daily'] && $chart['from'] && $chart['to'])
                <span data-chart-period>{{ __(($chart['granularity'] ?? 'daily') === 'weekly' ? 'chart.weekly_period' : 'chart.daily_period', ['from' => Format::date($chart['from']), 'to' => Format::date($chart['to'])]) }}</span>
            @else
                <span>{{ __('nav.as_of', ['time' => Format::asOf($chart['asOf'])]) }}</span>
            @endif
            @if ($chart['previousClose'] !== null)
                <span class="flex items-center gap-1.5"><span class="inline-block w-4 border-t border-dashed border-muted" aria-hidden="true"></span>{{ __('chart.previous_close', ['value' => $isIndex ? Format::number($chart['previousClose'], 2) : Format::rupiah($chart['previousClose'])]) }}</span>
            @endif
        </div>
    @endif
</div>
