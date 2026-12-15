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
        <x-card flush class="overflow-hidden">
            <table class="w-full text-sm">
                <thead class="table-head">
                    <tr>
                        <th class="px-5 py-3">{{ __('watchlist.columns.ticker') }}</th>
                        <th class="px-5 py-3">{{ __('watchlist.columns.name') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('watchlist.columns.price') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('watchlist.columns.change') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('watchlist.columns.change_percent') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('watchlist.columns.market_cap') }}</th>
                        <th class="px-5 py-3">{{ __('watchlist.columns.data_date') }}</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-700">
                    @foreach ($stocks as $stock)
                        <tr wire:key="row-{{ $stock->ticker }}" class="hover:bg-navy-800/60">
                            <td class="px-5 py-3 font-semibold"><a href="{{ route('stocks.show', $stock) }}" wire:navigate class="text-accent hover:underline">{{ $stock->ticker }}</a></td>
                            <td class="px-5 py-3 text-muted">{{ $stock->name }}</td>
                            <td class="px-5 py-3 text-right">{{ Format::rupiah($stock->price) }}</td>
                            <td class="px-5 py-3 text-right"><x-change :value="$stock->price_change" type="rupiah" /></td>
                            <td class="px-5 py-3 text-right"><x-change :value="$stock->price_change_percent" /></td>
                            <td class="px-5 py-3 text-right">{{ Format::marketCap($stock->market_cap) }}</td>
                            <td class="px-5 py-3 text-muted">{{ Format::date($stock->data_date) }}</td>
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
