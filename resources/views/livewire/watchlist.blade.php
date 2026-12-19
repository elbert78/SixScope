@use('App\Support\Format')
<div>
    <x-page-heading :title="__('watchlist.title')" :chip="$stocks->isNotEmpty() ? trans_choice('watchlist.count', $stocks->count(), ['count' => $stocks->count()]) : null" :subtitle="__('watchlist.intro')">
        @if ($stocks->isNotEmpty())
            <x-slot:actions>
                <a href="{{ route('screener') }}" wire:navigate class="btn-secondary" data-watchlist-screener>
                    <x-icon name="funnel" class="size-4" />
                    {{ __('watchlist.find_in_screener') }}
                </a>
            </x-slot:actions>
        @endif
    </x-page-heading>

    <div class="space-y-5">
        @if ($message)
            <div class="alert-success" role="status"><x-icon name="check-circle" class="size-5 shrink-0" />{{ $message }}</div>
        @endif

        @if ($stocks->isEmpty())
            <x-empty-state icon="star" :title="__('watchlist.empty')">
                <p>{{ __('watchlist.empty_body') }}</p>
                <x-slot:action>
                    <a href="{{ route('screener') }}" wire:navigate class="btn">{{ __('watchlist.find_in_screener') }}</a>
                </x-slot:action>
            </x-empty-state>
        @else
            <x-card flush :title="__('watchlist.table_title')" :subtitle="__('watchlist.table_subtitle')" data-card="watchlist">
                <div class="overflow-x-auto border-t border-line">
                    <table class="w-full">
                        <thead>
                            <tr class="table-head">
                                <th scope="col" class="py-0 pr-3 pl-5 font-medium">{{ __('watchlist.columns.stock') }}</th>
                                <th scope="col" class="px-3 text-right font-medium">{{ __('watchlist.columns.price') }}</th>
                                <th scope="col" class="px-3 text-right font-medium whitespace-nowrap">{{ __('watchlist.columns.change_percent') }}</th>
                                <th scope="col" class="px-3 font-medium">{{ __('watchlist.columns.as_of') }}</th>
                                <th scope="col" class="px-3 text-right font-medium">{{ __('watchlist.columns.pe') }}</th>
                                <th scope="col" class="px-3 text-right font-medium">{{ __('watchlist.columns.pbv') }}</th>
                                <th scope="col" class="px-3 text-right font-medium whitespace-nowrap">{{ __('watchlist.columns.dividend_yield') }}</th>
                                <th scope="col" class="px-3 font-medium whitespace-nowrap">{{ __('watchlist.columns.next_event') }}</th>
                                <th scope="col" class="pr-5 pl-3"><span class="sr-only">{{ __('watchlist.remove') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($stocks as $stock)
                                @php $event = $nextEvents->get($stock->id); @endphp
                                <tr wire:key="row-{{ $stock->ticker }}" class="table-row h-[56px]">
                                    <td class="py-2 pr-3 pl-5">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <x-icon-tile :ticker="$stock->ticker" />
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="text-sm font-semibold text-primary hover:text-accent hover:underline">{{ $stock->ticker }}</a>
                                                    @unless ($stock->is_active)
                                                        <x-badge tone="warning">{{ __('stock.inactive') }}</x-badge>
                                                    @endunless
                                                </div>
                                                <div class="max-w-[260px] truncate text-xs text-muted" title="{{ $stock->name }}">{{ $stock->name }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="cell-num px-3 font-medium text-primary">{{ Format::rupiah($stock->price) }}</td>
                                    <td class="cell-num px-3"><x-change :value="$stock->price_change_percent" /></td>
                                    <td class="px-3 whitespace-nowrap tabular-nums" data-as-of>
                                        <span class="text-muted">{{ Format::asOf($stock->as_of) ?? Format::NA }}</span>
                                        <span class="block text-xs text-subtle">{{ __('watchlist.delayed_short') }}</span>
                                    </td>
                                    <td class="cell-num px-3 text-primary">{{ Format::multiple($stock->ratios?->pe) }}</td>
                                    <td class="cell-num px-3 text-primary">{{ Format::multiple($stock->ratios?->pbv) }}</td>
                                    <td class="cell-num px-3 text-primary">{{ Format::percent($stock->ratios?->dividend_yield) }}</td>
                                    <td class="px-3 whitespace-nowrap" data-next-event>
                                        @if ($event)
                                            <span class="inline-block w-[92px] text-primary tabular-nums">{{ Format::date($event->date) }}</span>
                                            <x-badge :tone="match ($event->type->value) { 'dividend' => 'blue', 'earnings' => 'purple', default => 'muted' }">{{ __('watchlist.event_types.'.$event->type->value) }}</x-badge>
                                        @else
                                            <span class="text-subtle">—</span>
                                        @endif
                                    </td>
                                    <td class="pr-5 pl-3 text-right">
                                        <button type="button" wire:click="remove('{{ $stock->ticker }}')" wire:confirm="{{ __('watchlist.remove_confirm', ['ticker' => $stock->ticker]) }}" class="btn-ghost btn-sm hover:text-negative" aria-label="{{ __('watchlist.remove_named', ['ticker' => $stock->ticker]) }}">
                                            <x-icon name="x-mark" class="size-4" />
                                            {{ __('watchlist.remove') }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        @endif
    </div>
</div>
