@use('App\Support\Format')
<div class="space-y-6">
    @if ($flash)
        <div class="alert-success" role="status" data-message>{{ $flash }}</div>
    @endif
    @error('transactionDelete')
        <div class="alert-error" role="alert">{{ $message }}</div>
    @enderror

    <div class="flex flex-wrap items-center gap-3" data-portfolio-tabs>
        @foreach ($this->portfolios as $option)
            <button type="button" wire:click="selectPortfolio({{ $option->id }})" wire:key="portfolio-{{ $option->id }}" @class([
                'rounded-full border px-4 py-1.5 text-sm font-semibold transition',
                'border-accent bg-accent text-navy-950' => $selected?->id === $option->id,
                'border-line-strong bg-navy-800 text-muted hover:text-white' => $selected?->id !== $option->id,
            ]) aria-pressed="{{ $selected?->id === $option->id ? 'true' : 'false' }}">{{ $option->name }}</button>
        @endforeach
        <button type="button" wire:click="startCreatePortfolio" class="btn-secondary !px-4 !py-1.5" data-new-portfolio>{{ __('portfolio.new') }}</button>
        @if ($selected)
            <button type="button" wire:click="startEditPortfolio" class="btn-secondary !px-4 !py-1.5" data-edit-portfolio>{{ __('portfolio.edit_settings') }}</button>
            <span class="text-xs text-subtle" data-fee-summary>{{ __('portfolio.fee_summary', ['buy' => Format::percent((float) $selected->buy_fee_pct), 'sell' => Format::percent((float) $selected->sell_fee_pct), 'tax' => Format::percent((float) $selected->dividend_tax_pct)]) }}</span>
        @endif
    </div>

    @if ($portfolioForm)
        <x-card :title="$portfolioForm === 'create' ? __('portfolio.new') : __('portfolio.edit_settings')" data-portfolio-form>
            <form wire:submit="savePortfolio" class="grid grid-cols-4 items-start gap-4">
                <div>
                    <label class="label" for="portfolio-name">{{ __('portfolio.name') }}</label>
                    <input id="portfolio-name" type="text" wire:model="portfolio.name" class="input" maxlength="100">
                    @error('portfolio.name') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                </div>
                @foreach (['buy_fee_pct' => 'buy_fee', 'sell_fee_pct' => 'sell_fee', 'dividend_tax_pct' => 'dividend_tax'] as $field => $label)
                    <div>
                        <label class="label" for="portfolio-{{ $field }}">{{ __('portfolio.'.$label) }}</label>
                        <input id="portfolio-{{ $field }}" type="text" inputmode="decimal" wire:model="portfolio.{{ $field }}" class="input">
                        @error('portfolio.'.$field) <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <div class="col-span-4 flex gap-3">
                    <button type="submit" class="btn">{{ __('common.save') }}</button>
                    <button type="button" wire:click="cancel" class="btn-secondary">{{ __('common.cancel') }}</button>
                </div>
            </form>
        </x-card>
    @endif

    @if (! $selected)
        <x-empty-state data-empty>
            <p>{{ __('portfolio.empty') }}</p>
        </x-empty-state>
    @else
        <div class="grid grid-cols-4 gap-4" data-totals>
            <x-card data-total="market_value">
                <div class="text-xs text-muted">{{ __('portfolio.totals.market_value') }}</div>
                <div class="mt-1 text-2xl font-bold">{{ Format::rupiah($totals['market_value']) }}</div>
                <div class="mt-1 text-xs text-subtle">{{ __('portfolio.totals.cost_basis') }}: {{ Format::rupiah($totals['cost_basis']) }}</div>
            </x-card>
            <x-card data-total="today_change">
                <div class="text-xs text-muted">{{ __('portfolio.totals.today_change') }}</div>
                <div class="mt-1 text-2xl font-bold"><x-change :value="$totals['today_change']" type="rupiah" /></div>
                <div class="mt-1 text-xs"><x-change :value="$totals['today_change_percent']" /></div>
            </x-card>
            <x-card data-total="unrealized">
                <div class="text-xs text-muted">{{ __('portfolio.totals.unrealized') }}</div>
                <div class="mt-1 text-2xl font-bold"><x-change :value="$totals['unrealized']" type="rupiah" /></div>
                <div class="mt-1 text-xs"><x-change :value="$totals['unrealized_percent']" /></div>
            </x-card>
            <x-card data-total="total_return">
                <div class="text-xs text-muted">{{ __('portfolio.totals.total_return') }}</div>
                <div class="mt-1 text-2xl font-bold"><x-change :value="$totals['total_return']" type="rupiah" /></div>
                <div class="mt-1 text-xs text-subtle">{{ __('portfolio.totals.realized') }}: {{ Format::signedRupiah($totals['realized']) }} · {{ __('portfolio.totals.dividends') }}: {{ Format::rupiah($totals['dividends']) }}</div>
            </x-card>
        </div>

        <x-card :title="__('portfolio.chart_title')" data-card="value-chart">
            @if (count($chart['labels']) === 0)
                <x-empty-state>{{ __('portfolio.chart_empty') }}</x-empty-state>
            @else
                <div class="mb-4 flex justify-end">
                    <x-range-toggle :ranges="array_fill_keys($ranges, true)" :active="$chartRange" action="setChartRange" />
                </div>
                <div
                    wire:ignore
                    wire:key="value-chart-{{ $selected->id }}"
                    x-data="priceChart(@js($chart))"
                    @chart-data.window="$event.detail.id === @js($this->getId()) && update($event.detail.chart)"
                    class="relative h-72"
                >
                    <canvas x-ref="canvas" role="img" aria-label="{{ __('portfolio.chart_title') }}"></canvas>
                </div>
            @endif
        </x-card>

        <x-card flush class="overflow-x-auto" :title="__('portfolio.holdings')" data-card="holdings">
            @if ($holdings->isEmpty())
                <p class="px-5 pb-5 text-sm text-muted">{{ __('portfolio.holdings_empty') }}</p>
            @else
                <table class="w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3">{{ __('portfolio.columns.ticker') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('portfolio.columns.lots') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('portfolio.columns.average_cost') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('portfolio.columns.price') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('portfolio.columns.market_value') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('portfolio.columns.today') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('portfolio.columns.unrealized') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('portfolio.columns.realized') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('portfolio.columns.dividends') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy-700">
                        @foreach ($holdings as $row)
                            <tr wire:key="holding-{{ $row['stock']->id }}" class="hover:bg-navy-800/60" data-holding="{{ $row['stock']->ticker }}">
                                <td class="px-5 py-3 font-semibold"><a href="{{ route('stocks.show', $row['stock']) }}" wire:navigate class="text-accent hover:underline">{{ $row['stock']->ticker }}</a></td>
                                <td class="px-5 py-3 text-right">{{ Format::number((float) $row['lots']) }}</td>
                                <td class="px-5 py-3 text-right">{{ Format::number($row['average_cost'], 2) }}</td>
                                <td class="px-5 py-3 text-right">{{ Format::rupiah($row['price']) }}</td>
                                <td class="px-5 py-3 text-right">{{ Format::rupiah($row['market_value']) }}</td>
                                <td class="px-5 py-3 text-right"><x-change :value="$row['today_change']" type="rupiah" /></td>
                                <td class="px-5 py-3 text-right">
                                    <x-change :value="$row['unrealized']" type="rupiah" />
                                    <span class="block text-xs"><x-change :value="$row['unrealized_percent']" /></span>
                                </td>
                                <td class="px-5 py-3 text-right"><x-change :value="$row['realized']" type="rupiah" /></td>
                                <td class="px-5 py-3 text-right">{{ Format::rupiah($row['dividends']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-card>

        <x-card flush :title="__('portfolio.transactions')" data-card="transactions">
            <div class="flex justify-end px-5 pb-3">
                <button type="button" wire:click="startTransaction" class="btn" data-add-transaction>{{ __('portfolio.add_transaction') }}</button>
            </div>

            @if ($transactionFormOpen)
                <form wire:submit="saveTransaction" class="mx-5 mb-5 grid grid-cols-6 items-start gap-4 rounded-xl border border-navy-700 bg-navy-950 p-4" data-transaction-form>
                    <div class="col-span-2">
                        <x-stock-picker :results="$stockResults" :error="$errors->first('transaction.stock_id') ?: $errors->first('stockId')" />
                    </div>
                    <div>
                        <label class="label" for="tx-type">{{ __('portfolio.columns.type') }}</label>
                        <select id="tx-type" wire:model="transaction.type" class="input">
                            <option value="buy">{{ __('portfolio.types.buy') }}</option>
                            <option value="sell">{{ __('portfolio.types.sell') }}</option>
                        </select>
                        @error('transaction.type') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="tx-date">{{ __('portfolio.columns.date') }}</label>
                        <input id="tx-date" type="date" wire:model="transaction.traded_on" class="input">
                        @error('transaction.traded_on') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="tx-lots">{{ __('portfolio.columns.lots') }}</label>
                        <input id="tx-lots" type="number" min="1" step="1" wire:model="transaction.lots" class="input">
                        @error('transaction.lots') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="tx-price">{{ __('portfolio.price_per_share') }}</label>
                        <input id="tx-price" type="text" inputmode="decimal" wire:model="transaction.price" class="input">
                        @error('transaction.price') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="tx-fee">{{ __('portfolio.fee_override') }}</label>
                        <input id="tx-fee" type="text" inputmode="decimal" wire:model="transaction.fee" class="input" placeholder="{{ __('portfolio.fee_auto') }}">
                        @error('transaction.fee') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </div>
                    <div class="col-span-4">
                        <label class="label" for="tx-notes">{{ __('portfolio.notes') }}</label>
                        <input id="tx-notes" type="text" wire:model="transaction.notes" class="input" maxlength="500">
                        @error('transaction.notes') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </div>
                    <div class="col-span-2 flex items-end justify-end gap-3 self-end">
                        <button type="submit" class="btn">{{ $editingTransactionId ? __('common.save') : __('portfolio.add') }}</button>
                        <button type="button" wire:click="cancel" class="btn-secondary">{{ __('common.cancel') }}</button>
                    </div>
                </form>
            @endif

            @if ($transactions->isEmpty())
                <p class="px-5 pb-5 text-sm text-muted">{{ __('portfolio.transactions_empty') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="table-head">
                            <tr>
                                <th class="px-5 py-3">{{ __('portfolio.columns.date') }}</th>
                                <th class="px-5 py-3">{{ __('portfolio.columns.ticker') }}</th>
                                <th class="px-5 py-3">{{ __('portfolio.columns.type') }}</th>
                                <th class="px-5 py-3 text-right">{{ __('portfolio.columns.lots') }}</th>
                                <th class="px-5 py-3 text-right">{{ __('portfolio.columns.price') }}</th>
                                <th class="px-5 py-3 text-right">{{ __('portfolio.columns.fee') }}</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy-700">
                            @foreach ($transactions as $row)
                                <tr wire:key="tx-{{ $row->id }}" class="hover:bg-navy-800/60" data-transaction="{{ $row->id }}">
                                    <td class="whitespace-nowrap px-5 py-3">{{ Format::date($row->traded_on) }}</td>
                                    <td class="px-5 py-3 font-semibold"><a href="{{ route('stocks.show', $row->stock) }}" wire:navigate class="text-accent hover:underline">{{ $row->stock->ticker }}</a></td>
                                    <td class="px-5 py-3"><x-badge :tone="$row->type->value === 'buy' ? 'positive' : 'negative'">{{ __('portfolio.types.'.$row->type->value) }}</x-badge></td>
                                    <td class="px-5 py-3 text-right">{{ Format::number((float) $row->lots) }}</td>
                                    <td class="px-5 py-3 text-right">{{ Format::rupiah((float) $row->price) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        {{ Format::rupiah((float) $calculator->fee($selected, $row)) }}
                                        @if ($row->fee === null)<span class="text-xs text-subtle">{{ __('portfolio.fee_auto_tag') }}</span>@endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right">
                                        <button type="button" wire:click="editTransaction({{ $row->id }})" class="btn-secondary !px-3 !py-1 !text-xs">{{ __('common.edit') }}</button>
                                        <button type="button" wire:click="deleteTransaction({{ $row->id }})" wire:confirm="{{ __('portfolio.delete_transaction_confirm') }}" class="btn-secondary !px-3 !py-1 !text-xs">{{ __('common.delete') }}</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-5">{{ $transactions->links('pagination.compact') }}</div>
            @endif
        </x-card>

        <x-card flush :title="__('portfolio.dividends')" data-card="dividends">
            <p class="px-5 pb-3 text-xs text-muted">{{ __('portfolio.dividends_hint') }}</p>

            @if ($editingDividendId)
                <form wire:submit="saveDividend" class="mx-5 mb-5 grid grid-cols-4 items-start gap-4 rounded-xl border border-navy-700 bg-navy-950 p-4" data-dividend-form>
                    <div>
                        <label class="label" for="div-shares">{{ __('portfolio.columns.shares') }}</label>
                        <input id="div-shares" type="number" min="0" step="1" wire:model="dividend.shares" class="input">
                        @error('dividend.shares') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="div-amount">{{ __('portfolio.columns.per_share') }}</label>
                        <input id="div-amount" type="text" inputmode="decimal" wire:model="dividend.amount_per_share" class="input">
                        @error('dividend.amount_per_share') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="div-tax">{{ __('portfolio.dividend_tax_override') }}</label>
                        <input id="div-tax" type="text" inputmode="decimal" wire:model="dividend.tax" class="input" placeholder="{{ __('portfolio.fee_auto') }}">
                        @error('dividend.tax') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-end gap-3 self-end">
                        <button type="submit" class="btn">{{ __('common.save') }}</button>
                        <button type="button" wire:click="cancel" class="btn-secondary">{{ __('common.cancel') }}</button>
                    </div>
                </form>
            @endif

            @if ($dividends->isEmpty())
                <p class="px-5 pb-5 text-sm text-muted">{{ __('portfolio.dividends_empty') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="table-head">
                            <tr>
                                <th class="px-5 py-3">{{ __('portfolio.columns.ex_date') }}</th>
                                <th class="px-5 py-3">{{ __('portfolio.columns.ticker') }}</th>
                                <th class="px-5 py-3 text-right">{{ __('portfolio.columns.shares') }}</th>
                                <th class="px-5 py-3 text-right">{{ __('portfolio.columns.per_share') }}</th>
                                <th class="px-5 py-3 text-right">{{ __('portfolio.columns.gross') }}</th>
                                <th class="px-5 py-3 text-right">{{ __('portfolio.columns.tax') }}</th>
                                <th class="px-5 py-3 text-right">{{ __('portfolio.columns.net') }}</th>
                                <th class="px-5 py-3">{{ __('portfolio.columns.status') }}</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy-700">
                            @foreach ($dividends as $row)
                                <tr wire:key="dividend-{{ $row->id }}" class="hover:bg-navy-800/60" data-dividend="{{ $row->id }}">
                                    <td class="whitespace-nowrap px-5 py-3">{{ Format::date($row->ex_date) }}</td>
                                    <td class="px-5 py-3 font-semibold"><a href="{{ route('stocks.show', $row->stock) }}" wire:navigate class="text-accent hover:underline">{{ $row->stock->ticker }}</a></td>
                                    <td class="px-5 py-3 text-right">{{ Format::number((float) $row->shares) }}</td>
                                    <td class="px-5 py-3 text-right">{{ Format::number((float) $row->amount_per_share, 2) }}</td>
                                    <td class="px-5 py-3 text-right">{{ Format::rupiah((float) $row->gross) }}</td>
                                    <td class="px-5 py-3 text-right">{{ Format::rupiah((float) $row->tax) }}</td>
                                    <td class="px-5 py-3 text-right">{{ Format::rupiah((float) $row->net) }}</td>
                                    <td class="px-5 py-3"><x-badge :tone="$row->status->value === 'expected' ? 'warning' : 'accent'">{{ __('portfolio.dividend_status.'.$row->status->value) }}</x-badge></td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right">
                                        <button type="button" wire:click="editDividend({{ $row->id }})" class="btn-secondary !px-3 !py-1 !text-xs">{{ __('common.edit') }}</button>
                                        <button type="button" wire:click="deleteDividend({{ $row->id }})" wire:confirm="{{ __('portfolio.delete_dividend_confirm') }}" class="btn-secondary !px-3 !py-1 !text-xs">{{ __('common.delete') }}</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    @endif
</div>
