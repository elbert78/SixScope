<div class="space-y-8">
    <section class="py-6 text-center sm:py-10">
        <h1 class="text-3xl font-bold tracking-tight sm:text-5xl">Stock<span class="text-accent">Scope</span></h1>
        <p class="mt-3 text-gray-400">Screen, compare and track Indonesian (IDX) stocks in one place.</p>
        <div class="mx-auto mt-6 max-w-xl text-left">
            <livewire:global-search />
        </div>
        <div class="mt-5 flex flex-wrap justify-center gap-3">
            <a href="{{ route('screener') }}" wire:navigate class="btn">Stock Screener</a>
            <a href="{{ route('compare') }}" wire:navigate class="btn-secondary">Compare Stocks</a>
            <a href="{{ route('watchlist') }}" wire:navigate class="btn-secondary">Watchlist</a>
        </div>
    </section>

    @if (! $hasData)
        <x-empty-state>Market data is currently unavailable.</x-empty-state>
    @else
        <x-panel title="Market Overview">
            @if ($indices->isEmpty())
                <p class="text-sm text-gray-400">Index data is currently unavailable.</p>
            @else
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($indices as $index)
                        <div class="rounded-lg border border-navy-700 bg-navy-900 p-4" data-index="{{ $index->symbol }}">
                            <div class="text-sm text-gray-400">{{ $index->name }}</div>
                            <div class="mt-1 text-2xl font-bold">{{ \App\Support\Format::ratio($index->value) }}</div>
                            <div class="text-sm">
                                <x-change :value="$index->price_change_percent" />
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-panel>

        <div class="grid gap-6 md:grid-cols-2">
            @foreach (['Top 5 Gainers' => $gainers, 'Top 5 Losers' => $losers] as $title => $rows)
                <x-panel :title="$title">
                    @forelse ($rows as $stock)
                        <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="flex items-center justify-between gap-3 rounded-lg px-2 py-2 hover:bg-navy-700">
                            <span class="min-w-0">
                                <span class="font-semibold">{{ $stock->ticker }}</span>
                                <span class="ml-1 truncate text-sm text-gray-400">{{ $stock->name }}</span>
                            </span>
                            <span class="shrink-0 text-right text-sm">
                                <span class="block">{{ \App\Support\Format::rupiah($stock->price) }}</span>
                                <x-change :value="$stock->price_change_percent" />
                            </span>
                        </a>
                    @empty
                        <p class="text-sm text-gray-400">No data available.</p>
                    @endforelse
                </x-panel>
            @endforeach
        </div>

        <x-panel title="Featured Stocks">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($featured as $stock)
                    <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="rounded-lg border border-navy-700 bg-navy-900 p-4 hover:border-accent">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="font-bold">{{ $stock->ticker }}</span>
                            <x-change :value="$stock->price_change_percent" class="text-sm" />
                        </div>
                        <div class="truncate text-sm text-gray-400">{{ $stock->name }}</div>
                        <div class="mt-2 text-lg font-semibold">{{ \App\Support\Format::rupiah($stock->price) }}</div>
                        <div class="text-xs text-gray-400">Market cap {{ \App\Support\Format::marketCap($stock->market_cap) }}</div>
                    </a>
                @endforeach
            </div>
        </x-panel>

        @if ($dataDate)
            <p class="text-center text-xs text-gray-500">Data as of {{ $dataDate->format('j M Y') }}</p>
        @endif
    @endif
</div>
