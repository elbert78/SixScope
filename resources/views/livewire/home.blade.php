@use('App\Support\Format')
<div class="space-y-6">
    <x-card class="text-center">
        <x-logo class="justify-center" />
        <p class="mt-3 text-muted">{{ __('home.tagline') }}</p>
        <div class="mt-5 flex flex-wrap justify-center gap-3">
            <a href="{{ route('screener') }}" wire:navigate class="btn">{{ __('home.open_screener') }}</a>
            <a href="{{ route('compare') }}" wire:navigate class="btn-secondary">{{ __('home.open_compare') }}</a>
            <a href="{{ route('watchlist') }}" wire:navigate class="btn-secondary">{{ __('home.open_watchlist') }}</a>
        </div>
    </x-card>

    @if (! $hasData)
        <x-empty-state>{{ __('home.market_unavailable') }}</x-empty-state>
    @else
        <x-card :title="__('home.market_overview')">
            @if ($indices->isEmpty())
                <p class="text-sm text-muted">{{ __('home.indices_unavailable') }}</p>
            @else
                <div class="grid gap-4 grid-cols-2">
                    @foreach ($indices as $index)
                        <div class="rounded-xl border border-navy-700 bg-navy-950 p-4" data-index="{{ $index->symbol }}">
                            <div class="text-sm text-muted">{{ $index->name }}</div>
                            <div class="mt-1 text-2xl font-bold">{{ Format::ratio($index->value) }}</div>
                            <div class="text-sm">
                                <x-change :value="$index->price_change_percent" />
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        <div class="grid grid-cols-2 gap-6">
            @foreach ([__('home.top_gainers') => $gainers, __('home.top_losers') => $losers] as $title => $rows)
                <x-card :title="$title">
                    @forelse ($rows as $stock)
                        <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="flex items-center justify-between gap-3 rounded-xl px-2 py-2 hover:bg-navy-800">
                            <span class="min-w-0">
                                <span class="font-semibold">{{ $stock->ticker }}</span>
                                <span class="ml-1 truncate text-sm text-muted">{{ $stock->name }}</span>
                            </span>
                            <span class="shrink-0 text-right text-sm">
                                <span class="block">{{ Format::rupiah($stock->price) }}</span>
                                <x-change :value="$stock->price_change_percent" />
                            </span>
                        </a>
                    @empty
                        <p class="text-sm text-muted">{{ __('home.no_data') }}</p>
                    @endforelse
                </x-card>
            @endforeach
        </div>

        <x-card :title="__('home.featured')">
            <div class="grid grid-cols-3 gap-4">
                @foreach ($featured as $stock)
                    <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="rounded-xl border border-navy-700 bg-navy-950 p-4 transition hover:border-accent">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="font-bold">{{ $stock->ticker }}</span>
                            <x-change :value="$stock->price_change_percent" class="text-sm" />
                        </div>
                        <div class="truncate text-sm text-muted">{{ $stock->name }}</div>
                        <div class="mt-2 text-lg font-semibold">{{ Format::rupiah($stock->price) }}</div>
                        <div class="text-xs text-muted">{{ __('home.market_cap', ['value' => Format::marketCap($stock->market_cap)]) }}</div>
                    </a>
                @endforeach
            </div>
        </x-card>

        @if ($dataDate)
            <p class="text-center text-xs text-subtle">{{ __('home.data_as_of', ['date' => Format::date($dataDate)]) }}</p>
        @endif
    @endif
</div>
