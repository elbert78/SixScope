@use('App\Support\Format')
<div data-price-chart>
    @if (! $chart['hasData'])
        <x-empty-state>{{ __('chart.no_data') }}</x-empty-state>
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
            @chart-data.window="$event.detail.id === @js($this->getId()) && update($event.detail.chart)"
            class="relative h-80"
        >
            <canvas x-ref="canvas" role="img" aria-label="{{ __('chart.label', ['name' => $subjectLabel]) }}"></canvas>
        </div>

        <p class="mt-3 text-xs text-subtle" data-chart-as-of>
            {{ __('nav.as_of', ['time' => Format::asOf($chart['asOf'])]) }}
            @if ($chart['previousClose'] !== null)
                <span class="ml-2">{{ __('chart.previous_close', ['value' => Format::rupiah($chart['previousClose'])]) }}</span>
            @endif
        </p>
    @endif
</div>
