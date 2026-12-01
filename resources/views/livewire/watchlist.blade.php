@use('App\Support\Format')
<div class="space-y-4">
    <div>
        <h1 class="text-2xl font-bold">Watchlist</h1>
        <p class="text-sm text-gray-400">Stocks you are keeping an eye on.</p>
    </div>

    @if ($message)
        <div class="rounded-lg border border-positive/40 bg-positive/10 px-4 py-3 text-sm text-positive" role="status">{{ $message }}</div>
    @endif

    @if ($stocks->isEmpty())
        <x-empty-state>
            <p>Your Watchlist is empty.</p>
            <a href="{{ route('screener') }}" wire:navigate class="btn mt-4">Find stocks in the Screener</a>
        </x-empty-state>
    @else
        {{-- Table on larger screens --}}
        <div class="hidden overflow-x-auto rounded-xl border border-navy-700 bg-navy-800 md:block">
            <table class="w-full text-sm">
                <thead class="border-b border-navy-700 text-left text-xs uppercase tracking-wide text-gray-400">
                    <tr>
                        <th class="px-4 py-3">Ticker</th>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3 text-right">Price</th>
                        <th class="px-4 py-3 text-right">Change</th>
                        <th class="px-4 py-3 text-right">Change %</th>
                        <th class="px-4 py-3 text-right">Market cap</th>
                        <th class="px-4 py-3">Data date</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-700">
                    @foreach ($stocks as $stock)
                        <tr wire:key="row-{{ $stock->ticker }}" class="hover:bg-navy-700/50">
                            <td class="px-4 py-3 font-semibold"><a href="{{ route('stocks.show', $stock) }}" wire:navigate class="text-accent hover:underline">{{ $stock->ticker }}</a></td>
                            <td class="px-4 py-3 text-gray-300">{{ $stock->name }}</td>
                            <td class="px-4 py-3 text-right">{{ Format::rupiah($stock->price) }}</td>
                            <td class="px-4 py-3 text-right"><x-change :value="$stock->price_change" type="rupiah" /></td>
                            <td class="px-4 py-3 text-right"><x-change :value="$stock->price_change_percent" /></td>
                            <td class="px-4 py-3 text-right">{{ Format::marketCap($stock->market_cap) }}</td>
                            <td class="px-4 py-3 text-gray-400">{{ $stock->data_date?->format('j M Y') ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" wire:click="remove('{{ $stock->ticker }}')" wire:confirm="Remove {{ $stock->ticker }} from your Watchlist?" class="btn-secondary !px-2 !py-1 !text-xs">Remove</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Cards on small screens --}}
        <div class="space-y-3 md:hidden">
            @foreach ($stocks as $stock)
                <x-panel wire:key="card-{{ $stock->ticker }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="text-lg font-semibold text-accent hover:underline">{{ $stock->ticker }}</a>
                            <p class="truncate text-sm text-gray-400">{{ $stock->name }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold">{{ Format::rupiah($stock->price) }}</p>
                            <p class="text-sm"><x-change :value="$stock->price_change" type="rupiah" /> · <x-change :value="$stock->price_change_percent" /></p>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center justify-between text-xs text-gray-400">
                        <span>Mkt cap {{ Format::marketCap($stock->market_cap) }} · {{ $stock->data_date?->format('j M Y') ?? 'N/A' }}</span>
                        <button type="button" wire:click="remove('{{ $stock->ticker }}')" wire:confirm="Remove {{ $stock->ticker }} from your Watchlist?" class="btn-secondary !px-2 !py-1 !text-xs">Remove</button>
                    </div>
                </x-panel>
            @endforeach
        </div>
    @endif
</div>
