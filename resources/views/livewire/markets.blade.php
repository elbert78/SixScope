@use('App\Support\Format')
@use('Illuminate\Support\Facades\Route')
{{-- Markets (MKT-1..4): selectable index KPI cards + breadth, the selected index's chart, the sector heatmap, the sector table and the most active lists. --}}
@php
    $dataDate = $chartIndex?->data_date ?? $stocksAsOf;
    $scaleMin = '−'.Format::number(\App\Support\HeatmapColour::FULL_COLOUR_AT).'%';
    $scaleMax = '+'.Format::number(\App\Support\HeatmapColour::FULL_COLOUR_AT).'%';
    $breadthTotal = $breadth['advancers'] + $breadth['decliners'] + $breadth['unchanged'];
@endphp
<div>
    <x-page-heading :title="__('nav.items.markets')" :chip="$dataDate ? Format::date($dataDate) : null">
        <x-slot:actions>
            <x-as-of :at="$stocksAsOf" class="text-[13px]" />
        </x-slot:actions>
    </x-page-heading>

    <div class="space-y-5">
        @if ($indices->isNotEmpty())
            {{-- The selected index's chart beside the index cards that select it (and market breadth). --}}
            <div class="grid grid-cols-[minmax(0,16fr)_minmax(0,9fr)] gap-5">
                @if ($chartIndex)
                    <x-card :title="__('markets.chart_title', ['index' => \Illuminate\Support\Str::before($chartIndex->name, ' (')])" class="flex flex-col" data-card="chart">
                        <div class="flex min-h-0 flex-1 flex-col">
                            <livewire:price-chart :subject="$chartIndex" :grow="true" :key="'markets-chart-'.$chartIndex->id" />
                        </div>
                    </x-card>
                @endif

                <div class="grid auto-rows-fr gap-4" data-card="indices">
                    @foreach ($indices as $index)
                        <x-kpi-card
                            as="button"
                            wire:click="selectIndex('{{ $index->symbol }}')"
                            wire:key="index-{{ $index->id }}"
                            :title="$index->name"
                            :value="Format::ratio($index->value)"
                            size="md"
                            :period="__('markets.vs_previous_close')"
                            :accent="$index->symbol === '^JKSE' ? 'green' : 'orange'"
                            :points="$indexCloses[$index->id] ?? []"
                            :sparkline-label="__('markets.sessions', ['count' => count($indexCloses[$index->id] ?? [])])"
                            :selected="$chartIndex?->id === $index->id"
                            class="min-h-0"
                            data-index="{{ $index->symbol }}"
                        >
                            <x-change :value="$index->price_change" type="ratio" class="font-medium" />
                            <x-change :value="$index->price_change_percent" class="font-medium" />
                        </x-kpi-card>
                    @endforeach

                    <x-kpi-card
                        :title="__('markets.breadth_title')"
                        size="md"
                        accent="purple"
                        class="min-h-0"
                        data-breadth-card
                    >
                        @if ($breadthTotal === 0)
                            <x-slot:value><span class="text-subtle">{{ Format::NA }}</span></x-slot:value>
                            <span class="text-muted">{{ __('markets.no_data') }}</span>
                        @else
                            <x-slot:value>
                                <span class="text-positive">{{ Format::number((float) $breadth['advancers']) }}</span>
                                <span class="px-1 text-xl font-medium text-subtle" aria-hidden="true">/</span>
                                <span class="text-negative">{{ Format::number((float) $breadth['decliners']) }}</span>
                            </x-slot:value>
                            <span class="flex w-full flex-col gap-2 pt-1">
                                <span class="flex h-1.5 w-full gap-0.5 overflow-hidden rounded-full" role="img" aria-label="{{ __('markets.breadth', ['advancers' => Format::number((float) $breadth['advancers']), 'decliners' => Format::number((float) $breadth['decliners']), 'unchanged' => Format::number((float) $breadth['unchanged'])]) }}">
                                    <span class="rounded-full bg-positive" style="width: {{ round($breadth['advancers'] / $breadthTotal * 100, 2) }}%"></span>
                                    <span class="rounded-full bg-control" style="width: {{ round($breadth['unchanged'] / $breadthTotal * 100, 2) }}%"></span>
                                    <span class="rounded-full bg-negative" style="width: {{ round($breadth['decliners'] / $breadthTotal * 100, 2) }}%"></span>
                                </span>
                                <span class="flex items-center justify-between gap-2 text-xs text-muted">
                                    <span>{{ __('home.advancers') }}</span>
                                    <span class="tabular-nums">{{ __('markets.unchanged_count', ['count' => Format::number((float) $breadth['unchanged'])]) }}</span>
                                    <span>{{ __('home.decliners') }}<span class="sr-only">, {{ __('markets.vs_previous_close') }}</span></span>
                                </span>
                            </span>
                        @endif
                    </x-kpi-card>
                </div>
            </div>
        @endif

        <x-card :title="__('markets.heatmap')" :subtitle="__('markets.heatmap_legend')" data-card="heatmap" x-data="{ active: null }">
            @if ($heatmap['excluded'] > 0)
                <x-slot:actions>
                    <span class="text-xs text-subtle" data-excluded-note>{{ __('markets.excluded', ['count' => Format::number((float) $heatmap['excluded'])]) }}</span>
                </x-slot:actions>
            @endif
            @if (count($heatmap['sectors']) === 0)
                <x-empty-state icon="squares" embedded data-empty-heatmap>{{ __('markets.heatmap_empty') }}</x-empty-state>
            @else
                <a href="#markets-sectors" class="sr-only rounded-control focus:not-sr-only focus:mb-3 focus:inline-flex focus:px-3 focus:py-2 focus:text-sm focus:text-accent focus-ring" data-skip-heatmap>{{ __('markets.skip_heatmap') }}</a>
                <p id="markets-heatmap-keyboard" class="sr-only">{{ __('markets.heatmap_keyboard') }}</p>
                <div class="relative w-full overflow-hidden rounded-xl border border-line bg-navy-950" style="aspect-ratio: 2 / 1" role="group" aria-label="{{ __('markets.heatmap') }}" aria-describedby="markets-heatmap-keyboard" data-heatmap>
                    @foreach ($heatmap['sectors'] as $sector)
                        @php $sectorName = $sector['name'] ?? __('markets.no_sector'); @endphp
                        <div class="absolute border border-navy-950" style="left: {{ round($sector['left'], 3) }}%; top: {{ round($sector['top'], 3) }}%; width: {{ round($sector['width'], 3) }}%; height: {{ round($sector['height'], 3) }}%" data-sector="{{ $sectorName }}" title="{{ $sectorName }} {{ Format::percent($sector['change'], true) }}">
                            @if ($sector['headerPercent'] > 0)
                                <div class="absolute inset-x-0 top-0 flex items-center justify-between gap-2 overflow-hidden bg-navy-800 px-1.5 text-[11px] font-semibold text-muted" style="height: {{ round($sector['headerPercent'], 3) }}%">
                                    <span class="truncate">{{ $sectorName }}</span>
                                    <x-change :value="$sector['change']" class="shrink-0" />
                                </div>
                            @endif
                            <div class="absolute inset-x-0 bottom-0" style="top: {{ round($sector['headerPercent'], 3) }}%">
                                @foreach ($sector['tiles'] as $tile)
                                    <a
                                        href="{{ route('stocks.show', ['stock' => $tile['ticker']]) }}"
                                        wire:navigate
                                        wire:key="tile-{{ $tile['ticker'] }}"
                                        tabindex="-1"
                                        aria-label="{{ $tileLabel = __('markets.tile_label', ['ticker' => $tile['ticker'], 'name' => $tile['name'], 'change' => Format::percent($tile['change'], true), 'cap' => Format::marketCap($tile['market_cap'])]) }}"
                                        x-on:mouseenter="active = @js($tileLabel)"
                                        x-on:mouseleave="active = null"
                                        class="absolute flex flex-col items-center justify-center overflow-hidden border border-navy-950 text-center text-[11px] leading-tight text-primary tabular-nums transition hover:z-10 hover:outline hover:outline-1 hover:-outline-offset-1 hover:outline-primary/60"
                                        style="left: {{ round($tile['left'], 3) }}%; top: {{ round($tile['top'], 3) }}%; width: {{ round($tile['width'], 3) }}%; height: {{ round($tile['height'], 3) }}%; {{ $tile['style'] }}"
                                        title="{{ $tile['ticker'] }} · {{ $tile['name'] }} · {{ Format::marketCap($tile['market_cap']) }} · {{ Format::percent($tile['change'], true) }}"
                                        data-tile="{{ $tile['ticker'] }}"
                                    >
                                        @if ($tile['showTicker'])
                                            <span class="font-semibold">{{ $tile['ticker'] }}</span>
                                        @endif
                                        @if ($tile['showChange'])
                                            <span>{{ Format::percent($tile['change'], true) }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3 flex items-center justify-between gap-4">
                    <p class="min-w-0 truncate text-xs text-muted" aria-hidden="true" data-heatmap-readout>
                        <span x-show="active" x-text="active" x-cloak class="font-medium text-primary"></span>
                        <span x-show="! active">{{ __('markets.heatmap_hint') }}</span>
                    </p>
                    <div class="flex shrink-0 flex-col items-stretch gap-1 text-[11px] leading-4 text-subtle tabular-nums" role="img" aria-label="{{ __('markets.heatmap_scale', ['min' => $scaleMin, 'max' => $scaleMax]) }}" data-heatmap-legend>
                        <span class="block h-2 w-36 rounded-full border border-line" style="{{ \App\Support\HeatmapColour::legendStyle() }}"></span>
                        <span class="flex justify-between" aria-hidden="true"><span>{{ $scaleMin }}</span><span>0%</span><span>{{ $scaleMax }}</span></span>
                    </div>
                </div>
            @endif
        </x-card>

        <x-card flush id="markets-sectors" tabindex="-1" class="scroll-mt-6 overflow-x-auto focus:outline-none" :title="__('markets.sectors')" :subtitle="__('markets.sectors_subtitle')" data-card="sectors">
            @if (count($sectorTable) === 0)
                <x-empty-state icon="chart-pie" compact embedded class="mx-5 mb-5" data-empty-sectors>{{ __('markets.no_data') }}</x-empty-state>
            @else
                <x-slot:actions>
                    <span class="chip tabular-nums">{{ __('markets.breadth', ['advancers' => Format::number((float) $breadth['advancers']), 'decliners' => Format::number((float) $breadth['decliners']), 'unchanged' => Format::number((float) $breadth['unchanged'])]) }}</span>
                </x-slot:actions>
                <table class="w-full">
                    <thead>
                        <tr class="table-head border-t">
                            <th class="px-5 font-medium">{{ __('markets.columns.sector') }}</th>
                            <th class="px-4 text-right font-medium">{{ __('markets.columns.stocks') }}</th>
                            <th class="px-4 text-right font-medium">{{ __('markets.columns.market_cap') }}</th>
                            <th class="px-4 text-right font-medium">{{ __('markets.columns.change') }}</th>
                            <th class="px-4 text-right font-medium">{{ __('markets.columns.advancers') }}</th>
                            <th class="px-4 text-right font-medium">{{ __('markets.columns.decliners') }}</th>
                            <th class="px-4 text-right font-medium">{{ __('markets.columns.median_pe') }}</th>
                            <th class="px-5 text-right font-medium">{{ __('markets.columns.median_pbv') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sectorTable as $row)
                            <tr wire:key="sector-{{ $row['sector'] ?? 'none' }}" class="table-row" data-sector-row>
                                <td class="px-5 font-medium text-primary">
                                    @if ($row['sector'] !== null && Route::has('screener'))
                                        <a href="{{ route('screener', ['filters' => ['sector' => $row['sector']]]) }}" wire:navigate class="rounded-sm hover:text-accent hover:underline focus-ring" aria-label="{{ __('markets.screen_sector', ['sector' => $row['sector']]) }}">{{ $row['sector'] }}</a>
                                    @else
                                        {{ $row['sector'] ?? __('markets.no_sector') }}
                                    @endif
                                </td>
                                <td class="cell-num px-4 text-muted">{{ Format::number((float) $row['stocks']) }}</td>
                                <td class="cell-num px-4">{{ Format::marketCap($row['market_cap']) }}</td>
                                <td class="cell-num px-4 font-medium"><x-change :value="$row['change_percent']" /></td>
                                <td class="cell-num px-4 text-positive">{{ Format::number((float) $row['advancers']) }}</td>
                                <td class="cell-num px-4 text-negative">{{ Format::number((float) $row['decliners']) }}</td>
                                <td class="cell-num px-4">{{ Format::multiple($row['median_pe']) }}</td>
                                <td class="cell-num px-5">{{ Format::multiple($row['median_pbv']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-card>

        <div class="grid grid-cols-2 gap-5">
            @foreach ([
                ['rows' => $mostActive, 'title' => 'most_active', 'card' => 'most-active', 'key' => 'active', 'last' => 'value'],
                ['rows' => $volumeSurge, 'title' => 'volume_surge', 'card' => 'volume-surge', 'key' => 'surge', 'last' => 'volume_multiple'],
            ] as $list)
                <x-card flush class="overflow-x-auto" :title="__('markets.'.$list['title'])" :subtitle="__('markets.'.$list['title'].'_subtitle')" data-card="{{ $list['card'] }}">
                    @if (count($list['rows']) === 0)
                        <x-empty-state icon="chart-bar" compact embedded class="mx-5 mb-5">{{ __('markets.no_data') }}</x-empty-state>
                    @else
                        <table class="w-full table-fixed">
                            <colgroup>
                                <col>
                                <col class="w-24">
                                <col class="w-[88px]">
                                <col class="w-32">
                            </colgroup>
                            <thead>
                                <tr class="table-head border-t">
                                    <th class="px-5 font-medium">{{ __('markets.columns.ticker') }}</th>
                                    <th class="px-3 text-right font-medium">{{ __('markets.columns.price') }}</th>
                                    <th class="px-3 text-right font-medium">{{ __('markets.columns.change') }}</th>
                                    <th class="px-5 text-right font-medium whitespace-nowrap">{{ __('markets.columns.'.$list['last']) }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($list['rows'] as $row)
                                    <tr wire:key="{{ $list['key'] }}-{{ $row['ticker'] }}" class="table-row h-12" data-{{ $list['key'] }}-row>
                                        <td class="px-5 py-1.5">
                                            <a href="{{ route('stocks.show', ['stock' => $row['ticker']]) }}" wire:navigate class="rounded-sm font-semibold text-accent hover:underline focus-ring">{{ $row['ticker'] }}</a>
                                            <span class="block truncate text-xs text-muted">{{ $row['name'] }}</span>
                                        </td>
                                        <td class="cell-num px-3">{{ Format::rupiah($row['price']) }}</td>
                                        <td class="cell-num px-3 font-medium"><x-change :value="$row['change_percent']" /></td>
                                        <td class="cell-num px-5">{{ $list['key'] === 'active' ? Format::marketCap($row['value']) : Format::multiple($row['multiple']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </x-card>
            @endforeach
        </div>
    </div>
</div>
