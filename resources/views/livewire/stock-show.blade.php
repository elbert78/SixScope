@php
    use App\Support\Format;

    $indicators = [
        ['Market Cap', Format::marketCap($stock->market_cap), $stock->market_cap],
        ['P/E Ratio', Format::ratio($stock->pe_ratio), $stock->pe_ratio],
        ['Dividend Yield', Format::percent($stock->dividend_yield), $stock->dividend_yield],
        ['Revenue Growth', Format::percent($stock->revenue_growth, true), $stock->revenue_growth],
    ];
@endphp

<div class="space-y-6">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                <h1 class="text-2xl font-bold">{{ $stock->ticker }}</h1>
                <span class="text-lg text-gray-300">{{ $stock->name }}</span>
            </div>
            @if ($stock->sector)
                <p class="mt-1 text-sm text-gray-400">{{ $stock->sector }}</p>
            @endif
            <div class="mt-3 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                <span class="text-3xl font-semibold">{{ Format::rupiah($stock->price) }}</span>
                <span class="text-sm font-medium">
                    <x-change :value="$stock->price_change" type="rupiah" />
                    (<x-change :value="$stock->price_change_percent" />)
                </span>
            </div>
            <p class="mt-1 text-xs text-gray-500">Data as of {{ $stock->data_date?->format('j M Y') ?? 'N/A' }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <livewire:watchlist-button :stock="$stock" />
            <a href="{{ route('compare', ['symbols' => $stock->ticker]) }}" wire:navigate class="btn-secondary">Compare with…</a>
        </div>
    </header>

    <x-panel title="About the company">
        <p class="text-sm leading-relaxed text-gray-300">{{ filled($stock->description) ? $stock->description : 'No description available.' }}</p>
    </x-panel>

    <x-panel title="Key indicators">
        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($indicators as [$label, $display, $raw])
                <div class="rounded-lg bg-navy-900 p-3">
                    <dt class="text-xs text-gray-400">
                        {{ $label }}@if ($label === 'Revenue Growth') <span class="text-gray-500">(YoY, latest quarter)</span>@endif
                    </dt>
                    <dd class="mt-1 text-lg font-semibold {{ $raw === null ? 'text-gray-500' : '' }}">
                        {{ $display }}
                        @if ($raw === null)
                            <span class="ml-1 cursor-help align-middle text-xs font-normal text-gray-500" title="This data is not available from the data provider for this stock.">ⓘ</span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </x-panel>

    <x-panel title="Historical price">
        @if (! $chart['hasPrices'])
            <x-empty-state>Historical price data is not available for this stock.</x-empty-state>
        @else
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex gap-1" role="group" aria-label="Chart range">
                    @foreach ($chart['availability'] as $rangeKey => $available)
                        <button
                            type="button"
                            wire:click="setRange('{{ $rangeKey }}')"
                            @disabled(! $available)
                            @if (! $available) title="Not enough price history for this range" @endif
                            @class([
                                'rounded-md px-3 py-1 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-40',
                                'bg-accent text-white' => $chart['active'] === $rangeKey,
                                'bg-navy-700 text-gray-300 hover:bg-navy-600' => $chart['active'] !== $rangeKey,
                            ])
                        >{{ $rangeKey }}</button>
                    @endforeach
                </div>
                <p class="text-sm text-gray-400">
                    {{ $chart['active'] ?? 'All available data' }} change:
                    <x-change :value="$chart['change']" class="font-semibold" />
                </p>
            </div>

            <div wire:ignore x-data="priceChart(@js($chart['payload']))" @chart-data.window="update($event.detail.chart)" class="relative h-72 sm:h-96">
                <canvas x-ref="canvas" role="img" aria-label="Price history chart for {{ $stock->ticker }}"></canvas>
            </div>
        @endif
    </x-panel>
</div>
