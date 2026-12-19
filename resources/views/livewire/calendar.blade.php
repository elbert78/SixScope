@use('App\Support\Format')
@use('Illuminate\Support\Carbon')
@php
    $eventCount = $entries->flatten(1)->count();
    $listingTotal = $listing['stocks']->count();
@endphp
<div>
    <x-page-heading :title="__('nav.items.calendar')" :subtitle="__('calendar.subtitle')" />

    <div class="grid grid-cols-[minmax(0,65fr)_minmax(0,35fr)] items-start gap-5">
        <div class="space-y-5">
            <x-card flush :title="__('calendar.upcoming')" :subtitle="__('calendar.upcoming_summary', ['days' => $activeDays, 'count' => Format::number((float) $eventCount)])" data-card="upcoming">
                <x-slot:actions>
                    <div class="segmented" role="group" aria-label="{{ __('calendar.scope') }}" data-scope-filter>
                        @foreach ($scopes as $option)
                            <button type="button" wire:click="setScope('{{ $option->value }}')" aria-pressed="{{ $activeScope === $option ? 'true' : 'false' }}" @class(['segmented-item', 'segmented-item-active' => $activeScope === $option])>{{ __('calendar.scopes.'.$option->value) }}</button>
                        @endforeach
                    </div>
                    <div class="segmented" role="group" aria-label="{{ __('calendar.range') }}" data-range-filter>
                        @foreach ($ranges as $option)
                            <button type="button" wire:click="setDays({{ $option }})" aria-pressed="{{ $activeDays === $option ? 'true' : 'false' }}" @class(['segmented-item', 'segmented-item-active' => $activeDays === $option])>{{ __('calendar.days', ['days' => $option]) }}</button>
                        @endforeach
                    </div>
                </x-slot:actions>

                <div class="flex items-center gap-4 border-t border-line px-5 py-2.5 text-xs text-subtle" aria-hidden="true">
                    @foreach (['ex_dividend' => 'bg-chart-blue', 'earnings' => 'bg-chart-purple', 'holiday' => 'bg-warning'] as $type => $swatch)
                        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full {{ $swatch }}"></span>{{ __('calendar.types.'.$type) }}</span>
                    @endforeach
                </div>

                @if ($entries->isEmpty())
                    <div class="border-t border-line">
                        <x-empty-state embedded icon="calendar" :title="__('calendar.empty_title')" data-empty-upcoming>{{ __('calendar.empty') }}</x-empty-state>
                    </div>
                @else
                    @foreach ($entries as $date => $dayEntries)
                        @php $day = Carbon::parse($date)->locale(app()->getLocale()); @endphp
                        <section class="border-t border-line" wire:key="day-{{ $date }}" data-day="{{ $date }}">
                            <h3 class="flex h-10 items-center gap-2 bg-navy-950/50 px-5">
                                <span class="text-sm font-semibold text-primary tabular-nums">{{ Format::date($date) }}</span>
                                <span class="text-xs font-medium text-subtle">{{ $day->translatedFormat('l') }}</span>
                                <span class="ml-auto text-xs text-subtle tabular-nums">{{ trans_choice('calendar.event_count', $dayEntries->count(), ['count' => $dayEntries->count()]) }}</span>
                            </h3>
                            <ul class="divide-y divide-line/60">
                                @foreach ($dayEntries as $entry)
                                    @php
                                        $type = $entry['type']->value;
                                        $tone = match ($type) { 'ex_dividend' => 'blue', 'earnings' => 'purple', default => 'warning' };
                                    @endphp
                                    <li class="grid h-10 grid-cols-[112px_64px_minmax(0,1fr)_auto] items-center gap-3 px-5 text-[13px] transition-colors hover:bg-hover/40" data-entry="{{ $type }}">
                                        <x-badge :tone="$tone" class="w-full justify-center">{{ __('calendar.types.'.$type) }}</x-badge>
                                        @if ($entry['ticker'])
                                            <a href="{{ route('stocks.show', ['stock' => $entry['ticker']]) }}" wire:navigate class="justify-self-start font-semibold text-accent hover:underline">{{ $entry['ticker'] }}</a>
                                            <span class="truncate text-muted">{{ $entry['name'] }}</span>
                                            <span class="text-right whitespace-nowrap text-primary tabular-nums">
                                                @if ($entry['amount'] !== null)
                                                    {{ __('calendar.per_share', ['amount' => Format::number((float) $entry['amount'], 2)]) }}
                                                @endif
                                            </span>
                                        @else
                                            <span class="col-span-3 flex items-center gap-2 text-muted"><x-icon name="calendar" class="size-4 text-warning" />{{ $entry['reason'] ?? __('calendar.holiday') }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                @endif
            </x-card>

            <x-card :title="__('calendar.economic')" :subtitle="__('calendar.tradingview_note')" data-card="economic">
                <div wire:ignore class="tradingview-widget-container" x-data x-init="
                    const script = document.createElement('script');
                    script.src = @js($widget['src']);
                    script.async = true;
                    script.innerHTML = JSON.stringify(@js($widget['config']));
                    $el.appendChild(script);
                " data-tradingview-events>
                    <div class="tradingview-widget-container__widget"></div>
                    <p class="mt-3 text-xs text-subtle"><a href="https://www.tradingview.com/economic-calendar/" rel="noopener noreferrer" target="_blank" class="inline-flex items-center gap-1 hover:text-primary">{{ __('calendar.tradingview_attribution') }}<x-icon name="external-link" class="size-3" /></a></p>
                </div>
            </x-card>
        </div>

        <x-card :title="__('calendar.listing_updates')" :subtitle="__('calendar.new_listings', ['days' => \App\Livewire\Calendar::LISTING_DAYS])" data-card="listing-updates">
            @if ($listing['stocks']->isEmpty())
                <x-empty-state compact embedded class="mb-2" data-empty-listings>{{ __('calendar.no_new_listings') }}</x-empty-state>
            @else
                <ul class="divide-y divide-line/60" data-new-listings>
                    @foreach ($listing['stocks']->take($listingLimit) as $stock)
                        <li class="flex h-10 items-center gap-3 text-[13px]" wire:key="listing-{{ $stock->id }}">
                            <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="w-12 shrink-0 font-semibold text-accent hover:underline">{{ $stock->ticker }}</a>
                            <span class="min-w-0 flex-1 truncate text-muted">{{ $stock->name }}</span>
                            <span class="text-xs whitespace-nowrap text-subtle tabular-nums">{{ Format::date($stock->created_at) }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-2 flex items-center justify-between gap-3 text-xs text-subtle">
                    <span class="tabular-nums" data-listing-count>{{ __('calendar.listing_shown', ['shown' => Format::number((float) min($listingLimit, $listingTotal)), 'total' => Format::number((float) $listingTotal)]) }}</span>
                    @if ($listingTotal > $listingLimit)
                        <button type="button" wire:click="showMoreListings" wire:loading.attr="disabled" wire:target="showMoreListings" class="btn-ghost btn-sm" data-more-listings>{{ __('calendar.show_more_listings', ['count' => \App\Livewire\Calendar::LISTING_BATCH]) }}</button>
                    @endif
                </div>
            @endif

            <h3 class="mt-5 mb-1 border-t border-line pt-4 text-[13px] font-semibold text-primary">{{ __('calendar.listing_news') }}</h3>
            @if ($listing['news']->isEmpty())
                <x-empty-state compact embedded data-empty-listing-news>{{ __('calendar.no_listing_news') }}</x-empty-state>
            @else
                <ul class="divide-y divide-line/60" data-listing-news>
                    @foreach ($listing['news'] as $item)
                        <li class="py-3 text-[13px]" wire:key="listing-news-{{ $item->id }}">
                            <a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer" class="group font-medium text-primary hover:text-accent">{{ $item->headline }}<x-icon name="external-link" class="ml-1 inline size-3 align-[-1px] text-subtle group-hover:text-accent" /></a>
                            <div class="mt-1 text-xs text-subtle">{{ $item->source }} · <span class="tabular-nums">{{ Format::date($item->published_at) }}</span></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
</div>
