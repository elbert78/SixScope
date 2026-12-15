<div class="space-y-6">
    <x-card>
        <div class="grid grid-cols-3 gap-4">
            <div class="col-span-3">
                <label for="news-search" class="label">{{ __('news.search') }}</label>
                <input id="news-search" type="search" class="input" placeholder="{{ __('news.search_placeholder') }}" wire:model.live.debounce.300ms="search">
            </div>
            <div>
                <label for="news-source" class="label">{{ __('news.source') }}</label>
                <select id="news-source" class="input" wire:model.live="source">
                    <option value="">{{ __('news.all_sources') }}</option>
                    @foreach ($sources as $key => $name)
                        <option value="{{ $key }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="news-ticker" class="label">{{ __('news.ticker') }}</label>
                <input id="news-ticker" type="text" class="input uppercase" maxlength="10" placeholder="{{ __('news.ticker_placeholder') }}" wire:model.live.debounce.400ms="ticker">
            </div>
            <div class="flex flex-col justify-end gap-2 pb-1 text-sm">
                <label class="flex items-center gap-2">
                    <input type="checkbox" wire:model.live="watchlistOnly" data-filter="watchlist">
                    {{ __('news.watchlist_only') }}
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" wire:model.live="listingOnly" data-filter="listing">
                    {{ __('news.listing_only') }}
                </label>
            </div>
        </div>
        @if ($hasFilters)
            <button type="button" wire:click="clearFilters" class="mt-3 text-xs font-medium text-accent hover:underline">{{ __('news.clear_filters') }}</button>
        @endif
    </x-card>

    @if ($items->isEmpty())
        <x-empty-state data-empty-news>{{ $hasFilters ? __('news.empty_filtered') : __('news.empty') }}</x-empty-state>
    @else
        <x-card class="divide-y divide-navy-700 !py-2" data-news-list>
            @foreach ($items as $item)
                <x-news-item :item="$item" wire:key="news-{{ $item->id }}" />
            @endforeach
        </x-card>

        {{ $items->links('pagination.compact') }}
    @endif
</div>
