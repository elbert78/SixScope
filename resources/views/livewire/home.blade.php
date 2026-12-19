@use('App\Support\Format')
@use('Illuminate\Support\Facades\Route')
{{-- Overview (OV-1, OV-2): heading, three KPI cards, chart + watchlist, movers + upcoming, heatmap, news + portfolio. Cards for features whose route does not exist never render. --}}
@php
    $dataDate = $chartIndex?->data_date ?? $stocksAsOf;
    $kpiIndices = $indices->whereIn('symbol', ['^JKSE', '^JKLQ45']);
    $breadthSpan = match ($kpiIndices->count()) { 0 => 'col-span-3', 1 => 'col-span-2', default => '' };
    $viewAllClass = 'shrink-0 rounded-sm text-[13px] font-medium text-accent hover:underline focus-ring';
    $scaleMin = '−'.Format::number(\App\Support\HeatmapColour::FULL_COLOUR_AT).'%';
    $scaleMax = '+'.Format::number(\App\Support\HeatmapColour::FULL_COLOUR_AT).'%';
    $moverTabs = ['gainers' => 'top_gainers', 'losers' => 'top_losers', 'active' => 'most_active'];
@endphp
<div>
    <x-page-heading :title="__('nav.items.overview')" :chip="$dataDate ? Format::date($dataDate) : null">
        <x-slot:actions>
            <x-as-of :at="$stocksAsOf ?? $chartIndex?->as_of" class="text-[13px]" />
        </x-slot:actions>
    </x-page-heading>

    <div class="space-y-5">
        @if (! $hasData)
            <x-empty-state icon="chart-bar">{{ __('home.market_unavailable') }}</x-empty-state>
        @endif

        {{-- KPI row: IHSG (green), LQ45 (orange), market breadth (purple). --}}
        <div class="grid grid-cols-3 gap-5">
            @foreach ($kpiIndices as $index)
                @php $accent = $index->symbol === '^JKSE' ? 'green' : 'orange'; @endphp
                <x-kpi-card
                    :title="$index->name"
                    :value="Format::ratio($index->value)"
                    :period="__('home.vs_previous_close')"
                    :accent="$accent"
                    :points="$indexCloses[$index->id] ?? []"
                    :sparkline-label="__('home.sessions', ['count' => count($indexCloses[$index->id] ?? [])])"
                    data-index="{{ $index->symbol }}"
                >
                    <x-change :value="$index->price_change" type="ratio" class="font-medium" />
                    <x-change :value="$index->price_change_percent" class="font-medium" />
                </x-kpi-card>
            @endforeach

            <x-kpi-card
                :title="__('home.breadth_title')"
                :period="$breadth['total'] > 0 ? __('home.vs_previous_close') : null"
                accent="purple"
                data-card="breadth"
                :class="$breadthSpan"
            >
                @if ($breadth['total'] === 0)
                    <x-slot:value><span class="text-subtle">{{ Format::NA }}</span></x-slot:value>
                    <span class="text-muted">{{ __('home.no_data') }}</span>
                @else
                    <x-slot:value>
                        <span class="text-positive" data-breadth="advancers">{{ Format::number((float) $breadth['advancers']) }}</span>
                        <span class="px-1 text-xl font-medium text-subtle" aria-hidden="true">/</span>
                        <span class="text-negative" data-breadth="decliners">{{ Format::number((float) $breadth['decliners']) }}</span>
                    </x-slot:value>
                    <span class="flex w-full flex-col gap-2 pt-1">
                        <span class="flex h-1.5 w-full gap-0.5 overflow-hidden rounded-full" role="img" aria-label="{{ __('home.breadth_bar') }}">
                            <span class="rounded-full bg-positive" style="width: {{ round($breadth['advancers'] / $breadth['total'] * 100, 2) }}%"></span>
                            <span class="rounded-full bg-control" style="width: {{ round($breadth['unchanged'] / $breadth['total'] * 100, 2) }}%"></span>
                            <span class="rounded-full bg-negative" style="width: {{ round($breadth['decliners'] / $breadth['total'] * 100, 2) }}%"></span>
                        </span>
                        <span class="flex items-center justify-between gap-2 text-xs text-muted">
                            <span>{{ __('home.advancers') }}</span>
                            <span class="tabular-nums">{!! str_replace(':count', '<span data-breadth="unchanged">'.e(Format::number((float) $breadth['unchanged'])).'</span>', e(__('home.unchanged_count'))) !!}</span>
                            <span>{{ __('home.decliners') }}</span>
                        </span>
                    </span>
                @endif
            </x-kpi-card>
        </div>

        {{-- Two columns (~64/36): the glowing IHSG chart and movers beside the watchlist and upcoming events. --}}
        <div class="grid grid-cols-[minmax(0,16fr)_minmax(0,9fr)] items-start gap-5">
            <div class="min-w-0 space-y-5">
                @if ($chartIndex)
                    <x-card :title="__('home.chart_title', ['index' => \Illuminate\Support\Str::before($chartIndex->name, ' (')])" data-card="index">
                        @if (Route::has('markets'))
                            <x-slot:actions>
                                <a href="{{ route('markets') }}" wire:navigate class="{{ $viewAllClass }}">{{ __('home.open_markets') }}</a>
                            </x-slot:actions>
                        @endif
                        <livewire:price-chart :subject="$chartIndex" presentation="area" :key="'overview-chart-'.$chartIndex->id" />
                    </x-card>
                @endif

                <x-card
                    :title="__('home.movers')"
                    :subtitle="__('home.movers_subtitle')"
                    data-card="movers"
                    x-data="{
                        tab: 'gainers',
                        tabs: ['gainers', 'losers', 'active'],
                        select(index) {
                            this.tab = this.tabs[(index + this.tabs.length) % this.tabs.length];
                            this.$nextTick(() => this.$refs['tab-' + this.tab].focus());
                        },
                    }"
                >
                    <x-slot:actions>
                        <div class="segmented" role="tablist" aria-label="{{ __('home.movers') }}">
                            @foreach ($moverTabs as $tab => $label)
                                <button
                                    type="button"
                                    role="tab"
                                    id="movers-tab-{{ $tab }}"
                                    aria-controls="movers-panel-{{ $tab }}"
                                    aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                    tabindex="{{ $loop->first ? 0 : -1 }}"
                                    x-ref="tab-{{ $tab }}"
                                    @click="tab = '{{ $tab }}'"
                                    @keydown.right.prevent="select({{ $loop->index + 1 }})"
                                    @keydown.left.prevent="select({{ $loop->index - 1 }})"
                                    @keydown.home.prevent="select(0)"
                                    @keydown.end.prevent="select(tabs.length - 1)"
                                    :aria-selected="(tab === '{{ $tab }}').toString()"
                                    :tabindex="tab === '{{ $tab }}' ? 0 : -1"
                                    :class="tab === '{{ $tab }}' ? 'segmented-item-active' : ''"
                                    @class(['segmented-item', 'segmented-item-active' => $loop->first])
                                >{{ __('home.'.$label) }}</button>
                            @endforeach
                        </div>
                    </x-slot:actions>

                    @foreach (array_keys($moverTabs) as $tab)
                        <div
                            id="movers-panel-{{ $tab }}"
                            role="tabpanel"
                            aria-labelledby="movers-tab-{{ $tab }}"
                            x-show="tab === '{{ $tab }}'"
                            @if ($tab !== 'gainers') x-cloak @endif
                            data-movers="{{ $tab }}"
                        >
                            @forelse ($movers[$tab] as $stock)
                                <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="list-row focus-ring-inset">
                                    <x-icon-tile :ticker="$stock->ticker" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-primary">{{ $stock->ticker }}</span>
                                        <span class="block truncate text-xs text-muted">{{ $stock->name }}</span>
                                    </span>
                                    @if ($tab === 'active')
                                        <span class="shrink-0 text-xs whitespace-nowrap text-muted tabular-nums">{{ __('home.traded_value', ['value' => Format::marketCap($stock->traded_value)]) }}</span>
                                    @endif
                                    <span class="w-28 shrink-0 text-right text-sm tabular-nums">
                                        <span class="block whitespace-nowrap text-primary">{{ Format::rupiah($stock->price) }}</span>
                                        <x-change :value="$stock->price_change_percent" class="block text-xs" />
                                    </span>
                                </a>
                            @empty
                                <x-empty-state icon="chart-bar" compact embedded>{{ __('home.no_data') }}</x-empty-state>
                            @endforelse
                        </div>
                    @endforeach
                </x-card>
            </div>

            <div class="min-w-0 space-y-5">
                <x-card :title="__('nav.items.watchlist')" :subtitle="$watchlist->isNotEmpty() ? __('home.watchlist_subtitle', ['count' => \App\Livewire\Home::SPARKLINE_POINTS]) : null" data-card="watchlist">
                    @if (Route::has('watchlist'))
                        <x-slot:actions>
                            <a href="{{ route('watchlist') }}" wire:navigate class="{{ $viewAllClass }}">{{ __('home.view_all') }}</a>
                        </x-slot:actions>
                    @endif
                    @forelse ($watchlist as $stock)
                        @php
                            $closes = $watchlistCloses[$stock->id] ?? [];
                            $trend = match (true) {
                                count($closes) < 2 || max($closes) === min($closes) => 'muted',
                                end($closes) > reset($closes) => 'positive',
                                end($closes) < reset($closes) => 'negative',
                                default => 'muted',
                            };
                        @endphp
                        <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="list-row focus-ring-inset" data-watchlist-row="{{ $stock->ticker }}">
                            <x-icon-tile :ticker="$stock->ticker" />
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-primary">{{ $stock->ticker }}</span>
                                <span class="block truncate text-xs text-muted">{{ $stock->name }}</span>
                            </span>
                            <x-sparkline :points="$closes" :color="$trend" :fill="false" class="h-6 w-16 shrink-0" />
                            <span class="w-[92px] shrink-0 text-right text-sm tabular-nums">
                                <span class="block whitespace-nowrap text-primary">{{ Format::rupiah($stock->price) }}</span>
                                <x-change :value="$stock->price_change_percent" class="block text-xs" />
                            </span>
                        </a>
                    @empty
                        <x-empty-state icon="star" embedded>
                            {{ __('home.watchlist_empty') }}
                            <x-slot:action>
                                <a href="{{ route('screener') }}" wire:navigate class="btn">{{ __('watchlist.find_in_screener') }}</a>
                            </x-slot:action>
                        </x-empty-state>
                    @endforelse
                </x-card>

                <x-card :title="__('home.upcoming')" :subtitle="__('home.upcoming_subtitle')" data-card="upcoming">
                    @if (Route::has('calendar'))
                        <x-slot:actions>
                            <a href="{{ route('calendar') }}" wire:navigate class="{{ $viewAllClass }}">{{ __('home.view_all') }}</a>
                        </x-slot:actions>
                    @endif
                    @forelse ($upcoming->take(\App\Livewire\Home::UPCOMING_LIMIT) as $event)
                        <div class="list-row hover:bg-transparent" data-upcoming="{{ $event['type'] }}">
                            @if ($event['type'] === 'holiday')
                                <x-icon-tile icon="calendar" color="warning" />
                            @else
                                <x-icon-tile :icon="$event['type'] === 'earnings' ? 'document' : 'banknotes'" :color="$event['type'] === 'earnings' ? 'purple' : 'blue'" />
                            @endif
                            <span class="min-w-0 flex-1">
                                @if ($event['ticker'])
                                    <a href="{{ route('stocks.show', $event['ticker']) }}" wire:navigate class="block w-fit rounded-sm text-sm font-semibold text-primary hover:text-accent focus-ring">{{ $event['ticker'] }}</a>
                                @else
                                    <span class="block truncate text-sm font-semibold text-primary">{{ $event['reason'] ?? __('home.event_holiday') }}</span>
                                @endif
                                <span class="block truncate text-xs text-muted">{{ __('home.event_'.$event['type']) }}</span>
                            </span>
                            <span class="shrink-0 text-right tabular-nums">
                                <span class="block text-xs whitespace-nowrap text-muted">{{ Format::date($event['date']) }}</span>
                                @if ($event['amount'] !== null)
                                    <span class="block text-sm whitespace-nowrap text-primary">Rp {{ Format::number($event['amount'], 2) }}</span>
                                @endif
                            </span>
                        </div>
                    @empty
                        <x-empty-state icon="calendar" compact embedded>{{ __('home.upcoming_empty') }}</x-empty-state>
                    @endforelse
                    @if ($upcoming->count() > \App\Livewire\Home::UPCOMING_LIMIT)
                        <p class="mt-2 text-xs text-subtle">{{ __('home.upcoming_more', ['count' => $upcoming->count() - \App\Livewire\Home::UPCOMING_LIMIT]) }}</p>
                    @endif
                </x-card>
            </div>
        </div>

        @if (Route::has('markets'))
            <x-card :title="__('home.heatmap')" :subtitle="__('home.heatmap_legend')" data-card="heatmap" x-data="{ active: null }">
                <x-slot:actions>
                    <a href="{{ route('markets') }}" wire:navigate class="{{ $viewAllClass }}">{{ __('home.view_all') }}</a>
                </x-slot:actions>
                @if ($heatmap === [])
                    <x-empty-state icon="squares" compact embedded data-empty-heatmap>{{ __('home.heatmap_empty') }}</x-empty-state>
                @else
                    <div class="relative w-full overflow-hidden rounded-xl border border-line bg-navy-950" style="aspect-ratio: 10 / 3" data-heatmap>
                        @foreach ($heatmap as $sector)
                            @php
                                $sectorName = $sector['sector'] ?? __('markets.no_sector');
                                $tileLabel = __('home.heatmap_tile_label', ['sector' => $sectorName, 'change' => Format::percent($sector['change'], true), 'cap' => Format::marketCap($sector['market_cap'])]);
                            @endphp
                            <a
                                href="{{ route('markets') }}"
                                wire:navigate
                                class="absolute flex flex-col justify-between gap-1 overflow-hidden border border-navy-950 p-2.5 text-xs text-primary transition hover:z-10 hover:outline hover:outline-1 hover:-outline-offset-1 hover:outline-primary/60 focus-ring-inset"
                                style="left: {{ round($sector['left'], 3) }}%; top: {{ round($sector['top'], 3) }}%; width: {{ round($sector['width'], 3) }}%; height: {{ round($sector['height'], 3) }}%; {{ $sector['style'] }}"
                                data-sector="{{ $sector['sector'] ?? '' }}"
                                aria-label="{{ $tileLabel }}"
                                title="{{ $tileLabel }}"
                                x-on:mouseenter="active = @js($tileLabel)"
                                x-on:focus="active = @js($tileLabel)"
                                x-on:mouseleave="active = null"
                                x-on:blur="active = null"
                            >
                                @if ($sector['showName'])
                                    <span class="truncate font-semibold">{{ $sectorName }}</span>
                                @endif
                                @if ($sector['showChange'])
                                    <span class="truncate text-[13px] font-medium tabular-nums">{{ Format::percent($sector['change'], true) }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-4">
                        <p class="min-w-0 truncate text-xs text-muted" aria-hidden="true" data-heatmap-readout>
                            <span x-show="active" x-text="active" x-cloak class="font-medium text-primary"></span>
                            <span x-show="! active">{{ __('home.heatmap_hint') }}</span>
                        </p>
                        <div class="flex shrink-0 flex-col items-stretch gap-1 text-[11px] leading-4 text-subtle tabular-nums" role="img" aria-label="{{ __('home.heatmap_scale', ['min' => $scaleMin, 'max' => $scaleMax]) }}" data-heatmap-legend>
                            <span class="block h-2 w-36 rounded-full border border-line" style="{{ \App\Support\HeatmapColour::legendStyle() }}"></span>
                            <span class="flex justify-between" aria-hidden="true"><span>{{ $scaleMin }}</span><span>0%</span><span>{{ $scaleMax }}</span></span>
                        </div>
                    </div>
                @endif
            </x-card>
        @endif

        <div @class(['grid gap-5', 'grid-cols-[minmax(0,16fr)_minmax(0,9fr)]' => Route::has('portfolio')])>
            <x-card :title="__('home.news')" :subtitle="__('home.news_subtitle')" data-card="news" class="[&_[data-news-headline]]:line-clamp-2">
                @if (Route::has('news'))
                    <x-slot:actions>
                        <a href="{{ route('news') }}" wire:navigate class="{{ $viewAllClass }}">{{ __('home.view_all') }}</a>
                    </x-slot:actions>
                @endif
                @forelse ($news as $item)
                    <x-news-item :item="$item" compact class="border-t border-line py-3 first:border-t-0 first:pt-0" />
                @empty
                    <x-empty-state icon="newspaper" compact embedded data-empty-news>{{ __('home.news_empty') }}</x-empty-state>
                @endforelse
            </x-card>

            @if (Route::has('portfolio'))
                <x-card :title="__('home.portfolio')" :subtitle="__('home.portfolio_subtitle')" data-card="portfolio" class="flex flex-col">
                    @if ($portfolioTotals !== null)
                        <x-slot:actions>
                            <a href="{{ route('portfolio') }}" wire:navigate class="{{ $viewAllClass }}">{{ __('home.view_all') }}</a>
                        </x-slot:actions>
                    @endif
                    @if ($portfolioTotals === null)
                        <x-empty-state icon="briefcase" embedded class="flex-1" data-empty-portfolio>
                            {{ __('home.portfolio_empty') }}
                            <x-slot:action>
                                <a href="{{ route('portfolio') }}" wire:navigate class="btn">{{ __('home.portfolio_start') }}</a>
                            </x-slot:action>
                        </x-empty-state>
                    @else
                        <p class="text-[13px] text-muted">{{ __('home.portfolio_market_value') }}</p>
                        <p class="mt-1 text-[28px] leading-[34px] font-semibold tracking-[-0.02em] whitespace-nowrap tabular-nums" data-portfolio="market-value">{{ Format::rupiah($portfolioTotals['market_value']) }}</p>
                        <dl class="mt-4 divide-y divide-line border-t border-line text-sm">
                            <div class="flex h-11 items-center justify-between gap-3" data-portfolio="today">
                                <dt class="text-muted">{{ __('home.portfolio_today') }}</dt>
                                <dd class="tabular-nums"><x-change :value="$portfolioTotals['today_change']" type="rupiah" /> <x-change :value="$portfolioTotals['today_change_percent']" class="text-xs" /></dd>
                            </div>
                            <div class="flex h-11 items-center justify-between gap-3" data-portfolio="unrealized">
                                <dt class="text-muted">{{ __('home.portfolio_unrealized') }}</dt>
                                <dd><x-change :value="$portfolioTotals['unrealized']" type="rupiah" /></dd>
                            </div>
                            <div class="flex h-11 items-center justify-between gap-3" data-portfolio="total-return">
                                <dt class="text-muted">{{ __('home.portfolio_total_return') }}</dt>
                                <dd><x-change :value="$portfolioTotals['total_return']" type="rupiah" /></dd>
                            </div>
                        </dl>
                    @endif
                </x-card>
            @endif
        </div>
    </div>
</div>
