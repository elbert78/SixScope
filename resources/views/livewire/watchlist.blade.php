@use('App\Support\Format')
<div class="space-y-6">
    <p class="text-sm text-muted">{{ __('watchlist.intro') }}</p>

    @if ($message)
        <div class="alert-success" role="status">{{ $message }}</div>
    @endif

    @if ($stocks->isEmpty())
        <x-empty-state>
            <p>{{ __('watchlist.empty') }}</p>
            <a href="{{ route('screener') }}" wire:navigate class="btn mt-4">{{ __('watchlist.find_in_screener') }}</a>
        </x-empty-state>
    @else
        <x-card flush class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="table-head">
                    <tr>
                        <th class="px-5 py-3">{{ __('watchlist.columns.ticker') }}</th>
                        <th class="px-5 py-3">{{ __('watchlist.columns.name') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('watchlist.columns.price') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('watchlist.columns.change_percent') }}</th>
                        <th class="px-5 py-3">{{ __('watchlist.columns.as_of') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('watchlist.columns.pe') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('watchlist.columns.pbv') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('watchlist.columns.dividend_yield') }}</th>
                        <th class="px-5 py-3">{{ __('watchlist.columns.next_event') }}</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-700">
                    @foreach ($stocks as $stock)
                        @php $event = $nextEvents->get($stock->id); @endphp
                        <tr wire:key="row-{{ $stock->ticker }}" class="hover:bg-navy-800/60">
                            <td class="px-5 py-3 font-semibold">
                                <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="text-accent hover:underline">{{ $stock->ticker }}</a>
                                @unless ($stock->is_active)
                                    <x-badge tone="warning" class="ml-1">{{ __('stock.inactive') }}</x-badge>
                                @endunless
                            </td>
                            <td class="px-5 py-3 text-muted">{{ $stock->name }}</td>
                            <td class="px-5 py-3 text-right">{{ Format::rupiah($stock->price) }}</td>
                            <td class="px-5 py-3 text-right"><x-change :value="$stock->price_change_percent" /></td>
                            <td class="whitespace-nowrap px-5 py-3 text-muted" data-as-of>{{ Format::asOf($stock->as_of) ?? Format::NA }} <span class="text-xs text-subtle">{{ __('watchlist.delayed') }}</span></td>
                            <td class="px-5 py-3 text-right">{{ Format::multiple($stock->ratios?->pe ?? $stock->pe_ratio) }}</td>
                            <td class="px-5 py-3 text-right">{{ Format::multiple($stock->ratios?->pbv ?? $stock->pb_ratio) }}</td>
                            <td class="px-5 py-3 text-right">{{ Format::percent($stock->ratios?->dividend_yield ?? $stock->dividend_yield) }}</td>
                            <td class="whitespace-nowrap px-5 py-3" data-next-event>
                                @if ($event)
                                    {{ Format::date($event->date) }} <span class="text-xs text-muted">{{ __('watchlist.event_types.'.$event->type->value) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <button type="button" wire:click="remove('{{ $stock->ticker }}')" wire:confirm="{{ __('watchlist.remove_confirm', ['ticker' => $stock->ticker]) }}" class="btn-secondary !px-3 !py-1 !text-xs">{{ __('watchlist.remove') }}</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
    @endif
</div>
