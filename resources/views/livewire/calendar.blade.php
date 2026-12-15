@use('App\Support\Format')
<div class="grid grid-cols-3 items-start gap-6">
    <div class="col-span-2 space-y-6">
        <x-card flush :title="__('calendar.upcoming')" data-card="upcoming">
            <div class="flex items-center justify-between gap-4 px-5 pb-4">
                <div class="inline-flex gap-1 rounded-full border border-navy-700 bg-navy-950 p-1" role="group" aria-label="{{ __('calendar.scope') }}" data-scope-filter>
                    @foreach ($scopes as $option)
                        <button type="button" wire:click="setScope('{{ $option->value }}')" aria-pressed="{{ $activeScope === $option ? 'true' : 'false' }}" @class([
                            'rounded-full px-3.5 py-1 text-xs font-semibold transition',
                            'bg-accent text-navy-950' => $activeScope === $option,
                            'text-muted hover:text-white' => $activeScope !== $option,
                        ])>{{ __('calendar.scopes.'.$option->value) }}</button>
                    @endforeach
                </div>
                <div class="inline-flex gap-1 rounded-full border border-navy-700 bg-navy-950 p-1" role="group" aria-label="{{ __('calendar.range') }}" data-range-filter>
                    @foreach ($ranges as $option)
                        <button type="button" wire:click="setDays({{ $option }})" aria-pressed="{{ $activeDays === $option ? 'true' : 'false' }}" @class([
                            'rounded-full px-3.5 py-1 text-xs font-semibold transition',
                            'bg-accent text-navy-950' => $activeDays === $option,
                            'text-muted hover:text-white' => $activeDays !== $option,
                        ])>{{ __('calendar.days', ['days' => $option]) }}</button>
                    @endforeach
                </div>
            </div>

            @if ($entries->isEmpty())
                <p class="border-t border-navy-700 px-5 py-8 text-center text-sm text-muted" data-empty-upcoming>{{ __('calendar.empty') }}</p>
            @else
                @foreach ($entries as $date => $dayEntries)
                    <div class="border-t border-navy-700 px-5 py-3" wire:key="day-{{ $date }}" data-day="{{ $date }}">
                        <h3 class="mb-2 text-xs font-semibold text-muted">{{ Format::date($date) }}</h3>
                        <ul class="space-y-1.5">
                            @foreach ($dayEntries as $entry)
                                <li class="flex items-center gap-3 text-sm" data-entry="{{ $entry['type']->value }}">
                                    <x-badge :tone="match ($entry['type']->value) { 'ex_dividend' => 'positive', 'earnings' => 'accent', default => 'warning' }" class="w-28 justify-center">{{ __('calendar.types.'.$entry['type']->value) }}</x-badge>
                                    @if ($entry['ticker'])
                                        <a href="{{ route('stocks.show', ['stock' => $entry['ticker']]) }}" wire:navigate class="font-semibold text-accent hover:underline">{{ $entry['ticker'] }}</a>
                                        <span class="truncate text-muted">{{ $entry['name'] }}</span>
                                        @if ($entry['amount'] !== null)
                                            <span class="ml-auto whitespace-nowrap">{{ __('calendar.per_share', ['amount' => Format::number((float) $entry['amount'], 2)]) }}</span>
                                        @endif
                                    @else
                                        <span class="text-muted">{{ $entry['reason'] ?? __('calendar.holiday') }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            @endif
        </x-card>

        <x-card :title="__('calendar.economic')" data-card="economic">
            <div wire:ignore class="tradingview-widget-container" x-data x-init="
                const script = document.createElement('script');
                script.src = @js($widget['src']);
                script.async = true;
                script.innerHTML = JSON.stringify(@js($widget['config']));
                $el.appendChild(script);
            " data-tradingview-events>
                <div class="tradingview-widget-container__widget"></div>
                <p class="mt-2 text-xs text-subtle"><a href="https://www.tradingview.com/economic-calendar/" rel="noopener noreferrer" target="_blank" class="hover:text-white">{{ __('calendar.tradingview_attribution') }}</a></p>
            </div>
            <p class="mt-2 text-xs text-subtle">{{ __('calendar.tradingview_note') }}</p>
        </x-card>
    </div>

    <x-card :title="__('calendar.listing_updates')" data-card="listing-updates">
        <h3 class="mb-2 text-xs font-semibold text-muted">{{ __('calendar.new_listings', ['days' => \App\Livewire\Calendar::LISTING_DAYS]) }}</h3>
        @if ($listing['stocks']->isEmpty())
            <p class="mb-4 text-sm text-muted" data-empty-listings>{{ __('calendar.no_new_listings') }}</p>
        @else
            <ul class="mb-4 space-y-1.5" data-new-listings>
                @foreach ($listing['stocks'] as $stock)
                    <li class="flex items-baseline gap-2 text-sm" wire:key="listing-{{ $stock->id }}">
                        <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="font-semibold text-accent hover:underline">{{ $stock->ticker }}</a>
                        <span class="truncate text-muted">{{ $stock->name }}</span>
                        <span class="ml-auto whitespace-nowrap text-xs text-subtle">{{ Format::date($stock->created_at) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        <h3 class="mb-2 text-xs font-semibold text-muted">{{ __('calendar.listing_news') }}</h3>
        @if ($listing['news']->isEmpty())
            <p class="text-sm text-muted" data-empty-listing-news>{{ __('calendar.no_listing_news') }}</p>
        @else
            <ul class="space-y-3" data-listing-news>
                @foreach ($listing['news'] as $item)
                    <li class="text-sm" wire:key="listing-news-{{ $item->id }}">
                        <a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer" class="hover:text-accent">{{ $item->headline }}</a>
                        <div class="mt-0.5 text-xs text-subtle">{{ $item->source }} · {{ Format::date($item->published_at) }}</div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>
