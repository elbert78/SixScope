@use('App\Support\Format')
<div class="space-y-6">
    @if ($indices->isNotEmpty())
        <x-card data-card="indices">
            <div class="mb-4 grid grid-cols-2 gap-4">
                @foreach ($indices as $index)
                    <button type="button" wire:click="selectIndex('{{ $index->symbol }}')" wire:key="index-{{ $index->id }}" @class([
                        'rounded-xl border bg-navy-950 p-4 text-left transition',
                        'border-accent' => $chartIndex?->id === $index->id,
                        'border-navy-700 hover:border-line-strong' => $chartIndex?->id !== $index->id,
                    ]) data-index="{{ $index->symbol }}">
                        <div class="text-sm text-muted">{{ $index->name }}</div>
                        <div class="mt-1 flex items-baseline gap-3">
                            <span class="text-2xl font-bold">{{ Format::ratio($index->value) }}</span>
                            <span class="text-sm font-medium">
                                <x-change :value="$index->price_change" type="ratio" />
                                (<x-change :value="$index->price_change_percent" />)
                            </span>
                        </div>
                        <x-as-of :at="$index->as_of" />
                    </button>
                @endforeach
            </div>
            @if ($chartIndex)
                <livewire:price-chart :subject="$chartIndex" :key="'markets-chart-'.$chartIndex->id" />
            @endif
        </x-card>
    @endif

    <x-card :title="__('markets.heatmap')" data-card="heatmap">
        @if (count($heatmap['sectors']) === 0)
            <x-empty-state data-empty-heatmap>{{ __('markets.heatmap_empty') }}</x-empty-state>
        @else
            <div class="relative w-full overflow-hidden rounded-xl bg-navy-950" style="aspect-ratio: 2 / 1" data-heatmap>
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
                                    class="absolute flex flex-col items-center justify-center overflow-hidden border border-navy-950 text-center text-[11px] leading-tight text-white hover:brightness-125"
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
        @endif

        <div class="mt-3 flex items-center justify-between text-xs text-subtle">
            <span>{{ __('markets.heatmap_legend') }}</span>
            @if ($heatmap['excluded'] > 0)
                <span data-excluded-note>{{ __('markets.excluded', ['count' => Format::number((float) $heatmap['excluded'])]) }}</span>
            @endif
        </div>
    </x-card>

    <x-card flush class="overflow-x-auto" :title="__('markets.sectors')" data-card="sectors">
        @if (count($sectorTable) === 0)
            <p class="px-5 pb-5 text-sm text-muted" data-empty-sectors>{{ __('markets.no_data') }}</p>
        @else
            <p class="px-5 pb-3 text-xs text-muted">{{ __('markets.breadth', ['advancers' => Format::number((float) $breadth['advancers']), 'decliners' => Format::number((float) $breadth['decliners']), 'unchanged' => Format::number((float) $breadth['unchanged'])]) }}</p>
            <table class="w-full text-sm">
                <thead class="table-head">
                    <tr>
                        <th class="px-5 py-3">{{ __('markets.columns.sector') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('markets.columns.stocks') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('markets.columns.market_cap') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('markets.columns.change') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('markets.columns.advancers') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('markets.columns.decliners') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('markets.columns.median_pe') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('markets.columns.median_pbv') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-700">
                    @foreach ($sectorTable as $row)
                        <tr wire:key="sector-{{ $row['sector'] ?? 'none' }}" class="hover:bg-navy-800/60" data-sector-row>
                            <td class="px-5 py-3 font-semibold">{{ $row['sector'] ?? __('markets.no_sector') }}</td>
                            <td class="px-5 py-3 text-right">{{ Format::number((float) $row['stocks']) }}</td>
                            <td class="px-5 py-3 text-right">{{ Format::marketCap($row['market_cap']) }}</td>
                            <td class="px-5 py-3 text-right"><x-change :value="$row['change_percent']" /></td>
                            <td class="px-5 py-3 text-right text-positive">{{ Format::number((float) $row['advancers']) }}</td>
                            <td class="px-5 py-3 text-right text-negative">{{ Format::number((float) $row['decliners']) }}</td>
                            <td class="px-5 py-3 text-right">{{ Format::multiple($row['median_pe']) }}</td>
                            <td class="px-5 py-3 text-right">{{ Format::multiple($row['median_pbv']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-card>

    <div class="grid grid-cols-2 gap-6">
        <x-card flush class="overflow-x-auto" :title="__('markets.most_active')" data-card="most-active">
            @if (count($mostActive) === 0)
                <p class="px-5 pb-5 text-sm text-muted">{{ __('markets.no_data') }}</p>
            @else
                <table class="w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3">{{ __('markets.columns.ticker') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('markets.columns.price') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('markets.columns.change') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('markets.columns.value') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy-700">
                        @foreach ($mostActive as $row)
                            <tr wire:key="active-{{ $row['ticker'] }}" class="hover:bg-navy-800/60" data-active-row>
                                <td class="px-5 py-3"><a href="{{ route('stocks.show', ['stock' => $row['ticker']]) }}" wire:navigate class="font-semibold text-accent hover:underline">{{ $row['ticker'] }}</a> <span class="text-xs text-muted">{{ $row['name'] }}</span></td>
                                <td class="px-5 py-3 text-right">{{ Format::rupiah($row['price']) }}</td>
                                <td class="px-5 py-3 text-right"><x-change :value="$row['change_percent']" /></td>
                                <td class="px-5 py-3 text-right">{{ Format::marketCap($row['value']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-card>

        <x-card flush class="overflow-x-auto" :title="__('markets.volume_surge')" data-card="volume-surge">
            @if (count($volumeSurge) === 0)
                <p class="px-5 pb-5 text-sm text-muted">{{ __('markets.no_data') }}</p>
            @else
                <table class="w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3">{{ __('markets.columns.ticker') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('markets.columns.price') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('markets.columns.change') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('markets.columns.volume_multiple') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy-700">
                        @foreach ($volumeSurge as $row)
                            <tr wire:key="surge-{{ $row['ticker'] }}" class="hover:bg-navy-800/60" data-surge-row>
                                <td class="px-5 py-3"><a href="{{ route('stocks.show', ['stock' => $row['ticker']]) }}" wire:navigate class="font-semibold text-accent hover:underline">{{ $row['ticker'] }}</a> <span class="text-xs text-muted">{{ $row['name'] }}</span></td>
                                <td class="px-5 py-3 text-right">{{ Format::rupiah($row['price']) }}</td>
                                <td class="px-5 py-3 text-right"><x-change :value="$row['change_percent']" /></td>
                                <td class="px-5 py-3 text-right">{{ Format::multiple($row['multiple']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-card>
    </div>
</div>
