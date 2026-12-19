@use('App\Support\Format')
<div>
    <x-page-heading :title="__('nav.items.news')" :chip="trans_choice('news.headline_count', $items->total(), ['count' => Format::number((float) $items->total())])" :subtitle="__('news.subtitle')">
        @if ($hasFilters)
            <x-slot:actions>
                <button type="button" wire:click="clearFilters" class="btn-secondary btn-sm"><x-icon name="x-mark" class="size-4" />{{ __('news.clear_filters') }}</button>
            </x-slot:actions>
        @endif
    </x-page-heading>

    <div class="space-y-5">
        <x-card class="!py-4" data-news-filters>
            <div class="flex items-end gap-3">
                <div class="min-w-0 flex-1">
                    <label for="news-search" class="label">{{ __('news.search') }}</label>
                    <div class="relative">
                        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-subtle" />
                        <input id="news-search" type="search" class="input pl-9" placeholder="{{ __('news.search_placeholder') }}" wire:model.live.debounce.300ms="search">
                    </div>
                </div>
                <div class="w-44 shrink-0">
                    <label for="news-source" class="label">{{ __('news.source') }}</label>
                    <select id="news-source" class="input" wire:model.live="source">
                        <option value="">{{ __('news.all_sources') }}</option>
                        @foreach ($sources as $key => $name)
                            <option value="{{ $key }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-32 shrink-0">
                    <label for="news-ticker" class="label">{{ __('news.ticker') }}</label>
                    <input id="news-ticker" type="text" class="input uppercase placeholder:normal-case" maxlength="10" placeholder="{{ __('news.ticker_placeholder') }}" wire:model.live.debounce.400ms="ticker">
                </div>
                <fieldset class="flex shrink-0 items-center gap-2">
                    <legend class="sr-only">{{ __('news.show_only') }}</legend>
                    @foreach (['watchlist' => ['watchlistOnly', 'news.watchlist_only', 'star'], 'listing' => ['listingOnly', 'news.listing_only', 'bolt']] as $filter => [$property, $label, $icon])
                        <label class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-control border border-line-strong bg-raised px-3 text-[13px] font-medium whitespace-nowrap text-muted transition hover:border-control hover:text-primary has-[:checked]:border-accent/40 has-[:checked]:bg-accent/10 has-[:checked]:text-accent has-[:focus-visible]:shadow-focus">
                            <input type="checkbox" wire:model.live="{{ $property }}" data-filter="{{ $filter }}" class="size-3.5">
                            <x-icon :name="$icon" class="size-4" />
                            {{ __($label) }}
                        </label>
                    @endforeach
                </fieldset>
            </div>
        </x-card>

        @if ($items->isEmpty())
            <x-empty-state icon="newspaper" :title="$hasFilters ? __('news.empty_filtered_title') : __('news.empty_title')" data-empty-news>
                {{ $hasFilters ? __('news.empty_filtered') : __('news.empty') }}
                @if ($hasFilters)
                    <x-slot:action>
                        <button type="button" wire:click="clearFilters" class="btn-secondary">{{ __('news.clear_filters') }}</button>
                    </x-slot:action>
                @endif
            </x-empty-state>
        @else
            <x-card class="!py-1" data-news-list>
                <div class="divide-y divide-line">
                    @foreach ($items as $item)
                        <x-news-item :item="$item" wire:key="news-{{ $item->id }}" />
                    @endforeach
                </div>
            </x-card>

            {{ $items->links('pagination.compact') }}
        @endif
    </div>
</div>
