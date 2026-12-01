@php
    use App\Support\Format;

    $rows = [
        ['Price', 'price', fn ($s) => Format::rupiah($s->price)],
        ['Change', 'price_change_percent', fn ($s) => null],
        ['Market Cap', 'market_cap', fn ($s) => Format::marketCap($s->market_cap)],
        ['P/E Ratio', 'pe_ratio', fn ($s) => Format::ratio($s->pe_ratio)],
        ['Dividend Yield', 'dividend_yield', fn ($s) => Format::percent($s->dividend_yield)],
        ['Revenue Growth (YoY)', 'revenue_growth', fn ($s) => Format::percent($s->revenue_growth, true)],
        ['Sector', 'sector', fn ($s) => $s->sector ?: Format::NA],
    ];
@endphp

<div class="space-y-6">
    <h1 class="text-2xl font-bold">Compare stocks</h1>

    @if ($ignored !== [])
        <div class="rounded-lg border border-yellow-600/40 bg-yellow-500/10 px-4 py-2 text-sm text-yellow-200">
            Ignored unknown {{ \Illuminate\Support\Str::plural('symbol', count($ignored)) }}: {{ implode(', ', $ignored) }}.
        </div>
    @endif
    @if ($overflow > 0)
        <div class="rounded-lg border border-yellow-600/40 bg-yellow-500/10 px-4 py-2 text-sm text-yellow-200">
            You can compare at most {{ \App\Livewire\Compare::MAX_STOCKS }} stocks; the extra {{ $overflow }} {{ \Illuminate\Support\Str::plural('symbol', $overflow) }} {{ $overflow === 1 ? 'was' : 'were' }} ignored.
        </div>
    @endif

    <x-panel title="Selected stocks">
        <div class="mb-3 flex flex-wrap gap-2">
            @forelse ($stocks as $stock)
                <span wire:key="chip-{{ $stock->ticker }}" class="inline-flex items-center gap-2 rounded-full bg-navy-700 py-1 pl-3 pr-1 text-sm">
                    <span class="font-semibold">{{ $stock->ticker }}</span>
                    <button type="button" wire:click="remove('{{ $stock->ticker }}')" aria-label="Remove {{ $stock->ticker }}" class="flex h-6 w-6 items-center justify-center rounded-full text-gray-400 hover:bg-navy-600 hover:text-white">&times;</button>
                </span>
            @empty
                <span class="text-sm text-gray-400">No stocks selected yet.</span>
            @endforelse
        </div>

        @if ($isFull)
            <p class="text-sm text-gray-400">You have reached the maximum of {{ \App\Livewire\Compare::MAX_STOCKS }} stocks. Remove one to add another.</p>
        @else
            <div class="relative max-w-md">
                <input type="search" wire:model.live.debounce.200ms="search" placeholder="Add a stock (e.g. BBCA)" autocomplete="off" aria-label="Search stocks to compare" class="input">
                @if (trim($search) !== '')
                    <div class="absolute left-0 right-0 z-20 mt-1 overflow-hidden rounded-lg border border-navy-600 bg-navy-800 shadow-lg">
                        @forelse ($results as $result)
                            <button type="button" wire:key="result-{{ $result->ticker }}" wire:click="add('{{ $result->ticker }}')" class="flex w-full items-baseline gap-2 px-3 py-2 text-left text-sm hover:bg-navy-700">
                                <span class="font-semibold">{{ $result->ticker }}</span>
                                <span class="truncate text-gray-400">{{ $result->name }}</span>
                            </button>
                        @empty
                            <p class="px-3 py-2 text-sm text-gray-400">No matching stocks</p>
                        @endforelse
                    </div>
                @endif
            </div>
        @endif

        @if ($stocks->count() < 2)
            <p class="mt-3 text-sm text-accent">Select at least 2 stocks to compare.</p>
        @endif
    </x-panel>

    @if ($stocks->count() >= 2)
        <x-panel title="Comparison">
            <div class="-mx-4 overflow-x-auto sm:-mx-5">
                <table class="w-full min-w-max border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr>
                            <th class="sticky left-0 z-10 border-b border-navy-700 bg-navy-800 px-4 py-2 text-left text-xs font-medium text-gray-400 sm:px-5">Indicator</th>
                            @foreach ($stocks as $stock)
                                <th wire:key="th-{{ $stock->ticker }}" class="border-b border-navy-700 px-4 py-2 text-right">
                                    <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="font-semibold text-white hover:text-accent">{{ $stock->ticker }}</a>
                                    <div class="max-w-40 truncate text-xs font-normal text-gray-400">{{ $stock->name }}</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as [$label, $key, $display])
                            <tr>
                                <th scope="row" class="sticky left-0 z-10 border-b border-navy-700 bg-navy-800 px-4 py-2.5 text-left text-xs font-medium text-gray-400 sm:px-5">{{ $label }}</th>
                                @foreach ($stocks as $stock)
                                    <td wire:key="td-{{ $key }}-{{ $stock->ticker }}" @class([
                                        'whitespace-nowrap border-b border-navy-700 px-4 py-2.5 text-right',
                                        'bg-accent/10 font-semibold' => in_array($stock->ticker, $best[$key] ?? [], true),
                                    ])>
                                        @if ($key === 'price_change_percent')
                                            <x-change :value="$stock->price_change_percent" />
                                        @else
                                            {{ $display($stock) }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-gray-500">Highlighted cells mark the best value in a row (highest change, market cap, dividend yield and revenue growth; lowest positive P/E).</p>
        </x-panel>

        <x-panel title="Performance">
            @if ($chart['payload']['datasets'] === [])
                <x-empty-state>Historical price data is not available for the selected stocks.</x-empty-state>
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
                    <p class="text-xs text-gray-400">Return since start of range (0% = first close in range)</p>
                </div>

                <div wire:ignore x-data="priceChart(@js($chart['payload']))" @chart-data.window="update($event.detail.chart)" class="relative h-72 sm:h-96">
                    <canvas x-ref="canvas" role="img" aria-label="Normalised performance chart"></canvas>
                </div>
            @endif
            @if ($chart['withoutHistory'] !== [])
                <p class="mt-3 text-xs text-gray-400">No price history for {{ implode(', ', $chart['withoutHistory']) }}; not shown in the chart.</p>
            @endif
        </x-panel>
    @endif
</div>
