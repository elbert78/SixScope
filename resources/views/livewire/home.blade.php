@use('App\Support\Format')
@use('Illuminate\Support\Facades\Route')
{{-- Card grid (OV-1, OV-2). Later phases add Heatmap, Portfolio and News cards here; unbuilt cards never render. --}}
<div class="space-y-6">
    @if (! $hasData)
        <x-empty-state>{{ __('home.market_unavailable') }}</x-empty-state>
    @endif

    <div class="grid grid-cols-3 gap-6">
        @if ($indices->isNotEmpty())
            <x-card class="col-span-2" data-card="index">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-white">{{ __('home.index') }}</h2>
                    @if (Route::has('markets'))
                        <a href="{{ route('markets') }}" wire:navigate class="text-xs font-medium text-accent hover:underline">{{ __('home.view_all') }}</a>
                    @endif
                </div>

                <div class="mb-4 grid grid-cols-2 gap-4">
                    @foreach ($indices->whereIn('symbol', ['^JKSE', '^JKLQ45']) as $index)
                        <div class="rounded-xl border border-navy-700 bg-navy-950 p-4" data-index="{{ $index->symbol }}">
                            <div class="text-sm text-muted">{{ $index->name }}</div>
                            <div class="mt-1 flex items-baseline gap-3">
                                <span class="text-2xl font-bold">{{ Format::ratio($index->value) }}</span>
                                <span class="text-sm font-medium">
                                    <x-change :value="$index->price_change" type="ratio" />
                                    (<x-change :value="$index->price_change_percent" />)
                                </span>
                            </div>
                            <x-as-of :at="$index->as_of" />
                        </div>
                    @endforeach
                </div>

                @if ($chartIndex)
                    <livewire:price-chart :subject="$chartIndex" :key="'overview-chart-'.$chartIndex->id" />
                @endif
            </x-card>
        @endif

        <x-card data-card="breadth">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-white">{{ __('home.breadth') }}</h2>
            </div>
            @if ($breadth['total'] === 0)
                <p class="text-sm text-muted">{{ __('home.no_data') }}</p>
            @else
                <div class="flex h-3 overflow-hidden rounded-full bg-navy-800" role="img" aria-label="{{ __('home.breadth_bar') }}">
                    <div class="bg-positive" style="width: {{ $breadth['advancers'] / $breadth['total'] * 100 }}%"></div>
                    <div class="bg-subtle" style="width: {{ $breadth['unchanged'] / $breadth['total'] * 100 }}%"></div>
                    <div class="bg-negative" style="width: {{ $breadth['decliners'] / $breadth['total'] * 100 }}%"></div>
                </div>
                <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                    <div>
                        <dd class="text-xl font-semibold text-positive" data-breadth="advancers">{{ Format::number((float) $breadth['advancers']) }}</dd>
                        <dt class="text-xs text-muted">{{ __('home.advancers') }}</dt>
                    </div>
                    <div>
                        <dd class="text-xl font-semibold text-muted" data-breadth="unchanged">{{ Format::number((float) $breadth['unchanged']) }}</dd>
                        <dt class="text-xs text-muted">{{ __('home.unchanged') }}</dt>
                    </div>
                    <div>
                        <dd class="text-xl font-semibold text-negative" data-breadth="decliners">{{ Format::number((float) $breadth['decliners']) }}</dd>
                        <dt class="text-xs text-muted">{{ __('home.decliners') }}</dt>
                    </div>
                </dl>
                <p class="mt-4"><x-as-of :at="$stocksAsOf" /></p>
            @endif
        </x-card>

        <x-card class="col-span-2" data-card="movers" x-data="{ tab: 'gainers' }">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-white">{{ __('home.movers') }}</h2>
                <div class="inline-flex gap-1 rounded-full border border-navy-700 bg-navy-950 p-1" role="tablist" aria-label="{{ __('home.movers') }}">
                    @foreach (['gainers' => 'top_gainers', 'losers' => 'top_losers', 'active' => 'most_active'] as $tab => $label)
                        <button
                            type="button"
                            role="tab"
                            @click="tab = '{{ $tab }}'"
                            :aria-selected="(tab === '{{ $tab }}').toString()"
                            :class="tab === '{{ $tab }}' ? 'bg-accent text-navy-950' : 'text-muted hover:text-white'"
                            class="rounded-full px-3.5 py-1 text-xs font-semibold transition"
                        >{{ __('home.'.$label) }}</button>
                    @endforeach
                </div>
            </div>

            @foreach (['gainers', 'losers', 'active'] as $tab)
                <div x-show="tab === '{{ $tab }}'" @if ($tab !== 'gainers') x-cloak @endif data-movers="{{ $tab }}" role="tabpanel">
                    @forelse ($movers[$tab] as $stock)
                        <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="flex items-center justify-between gap-3 rounded-xl px-2 py-2 hover:bg-navy-800">
                            <span class="min-w-0">
                                <span class="font-semibold">{{ $stock->ticker }}</span>
                                <span class="ml-1 truncate text-sm text-muted">{{ $stock->name }}</span>
                            </span>
                            <span class="shrink-0 text-right text-sm">
                                <span class="block">{{ Format::rupiah($stock->price) }}</span>
                                @if ($tab === 'active')
                                    <span class="block text-xs text-muted">{{ __('home.traded_value', ['value' => Format::marketCap($stock->traded_value)]) }}</span>
                                @endif
                                <x-change :value="$stock->price_change_percent" />
                            </span>
                        </a>
                    @empty
                        <p class="text-sm text-muted">{{ __('home.no_data') }}</p>
                    @endforelse
                </div>
            @endforeach
            <p class="mt-3"><x-as-of :at="$stocksAsOf" /></p>
        </x-card>

        <x-card data-card="watchlist">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-white">{{ __('nav.items.watchlist') }}</h2>
                @if (Route::has('watchlist'))
                    <a href="{{ route('watchlist') }}" wire:navigate class="text-xs font-medium text-accent hover:underline">{{ __('home.view_all') }}</a>
                @endif
            </div>
            @forelse ($watchlist as $stock)
                <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="flex items-center justify-between gap-3 rounded-xl px-2 py-2 hover:bg-navy-800">
                    <span class="font-semibold">{{ $stock->ticker }}</span>
                    <span class="shrink-0 text-right text-sm">
                        <span class="block">{{ Format::rupiah($stock->price) }}</span>
                        <x-change :value="$stock->price_change_percent" />
                    </span>
                </a>
            @empty
                <x-empty-state class="!py-6">
                    <p>{{ __('home.watchlist_empty') }}</p>
                    <a href="{{ route('screener') }}" wire:navigate class="btn mt-3">{{ __('watchlist.find_in_screener') }}</a>
                </x-empty-state>
            @endforelse
            @if ($watchlist->isNotEmpty())
                <p class="mt-3"><x-as-of :at="$watchlist->max('as_of')" /></p>
            @endif
        </x-card>

        <x-card data-card="upcoming">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-white">{{ __('home.upcoming') }}</h2>
                @if (Route::has('calendar'))
                    <a href="{{ route('calendar') }}" wire:navigate class="text-xs font-medium text-accent hover:underline">{{ __('home.view_all') }}</a>
                @endif
            </div>
            @forelse ($upcoming->take(\App\Livewire\Home::UPCOMING_LIMIT) as $event)
                <div class="flex items-center justify-between gap-3 rounded-xl px-2 py-2 text-sm" data-upcoming="{{ $event['type'] }}">
                    <span class="min-w-0">
                        <span class="block text-xs text-muted">{{ Format::date($event['date']) }}</span>
                        @if ($event['ticker'])
                            <a href="{{ route('stocks.show', $event['ticker']) }}" wire:navigate class="font-semibold text-accent hover:underline">{{ $event['ticker'] }}</a>
                        @else
                            <span class="font-semibold">{{ $event['reason'] ?? __('home.event_holiday') }}</span>
                        @endif
                    </span>
                    <span class="shrink-0 text-right text-xs text-muted">
                        {{ __('home.event_'.$event['type']) }}
                        @if ($event['amount'] !== null)
                            <span class="block text-sm text-white">Rp {{ Format::number($event['amount'], 2) }}</span>
                        @endif
                    </span>
                </div>
            @empty
                <p class="text-sm text-muted">{{ __('home.upcoming_empty') }}</p>
            @endforelse
            @if ($upcoming->count() > \App\Livewire\Home::UPCOMING_LIMIT)
                <p class="mt-2 text-xs text-subtle">{{ __('home.upcoming_more', ['count' => $upcoming->count() - \App\Livewire\Home::UPCOMING_LIMIT]) }}</p>
            @endif
        </x-card>
    </div>
</div>
