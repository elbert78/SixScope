@use('App\Support\Format')
@php
    $th = 'px-3 font-medium whitespace-nowrap';
    $num = 'cell-num px-3';
@endphp
<div>
    <x-page-heading :title="__('portfolio.heading')" :subtitle="$selected ? null : __('portfolio.subtitle')">
        @if ($this->portfolios->isNotEmpty())
            <x-slot:actions>
                <button type="button" wire:click="startCreatePortfolio" class="btn-secondary" data-new-portfolio><x-icon name="plus" class="size-4" />{{ __('portfolio.new') }}</button>
            </x-slot:actions>
        @endif
    </x-page-heading>

    <div class="space-y-5">
        @if ($flash)
            <div class="alert-success" role="status" data-message><x-icon name="check-circle" class="size-5 shrink-0" />{{ $flash }}</div>
        @endif
        @error('transactionDelete')
            <div class="alert-error" role="alert"><x-icon name="exclamation-circle" class="size-5 shrink-0" />{{ $message }}</div>
        @enderror

        @if ($this->portfolios->isNotEmpty())
            <div class="flex flex-wrap items-center gap-x-4 gap-y-3 rounded-card border border-line bg-navy-900 px-4 py-3" data-portfolio-tabs>
                <span class="text-xs font-medium text-subtle">{{ __('portfolio.switch') }}</span>
                <div class="segmented" role="group" aria-label="{{ __('portfolio.switch') }}">
                    @foreach ($this->portfolios as $option)
                        <button type="button" wire:click="selectPortfolio({{ $option->id }})" wire:key="portfolio-{{ $option->id }}" @class(['segmented-item', 'segmented-item-active' => $selected?->id === $option->id]) aria-pressed="{{ $selected?->id === $option->id ? 'true' : 'false' }}">{{ $option->name }}</button>
                    @endforeach
                </div>
                @if ($selected)
                    <span class="h-5 w-px bg-line-strong" aria-hidden="true"></span>
                    <span class="flex items-center gap-2 text-[13px] text-muted tabular-nums" data-fee-summary><x-icon name="banknotes" class="size-4 text-subtle" />{{ __('portfolio.fee_summary', ['buy' => Format::percent((float) $selected->buy_fee_pct), 'sell' => Format::percent((float) $selected->sell_fee_pct), 'tax' => Format::percent((float) $selected->dividend_tax_pct)]) }}</span>
                    <button type="button" wire:click="startEditPortfolio" class="btn-ghost btn-sm ml-auto" data-edit-portfolio><x-icon name="pencil" class="size-4" />{{ __('portfolio.edit_settings') }}</button>
                @endif
            </div>
        @endif

        @if ($portfolioForm)
            <x-card :title="$portfolioForm === 'create' ? __('portfolio.new') : __('portfolio.edit_settings')" :subtitle="__('portfolio.form_hint')" data-portfolio-form>
                <form wire:submit="savePortfolio" class="grid grid-cols-4 items-start gap-4">
                    <div>
                        <label class="label" for="portfolio-name">{{ __('portfolio.name') }}</label>
                        <input id="portfolio-name" type="text" wire:model="portfolio.name" class="input" maxlength="100">
                        @error('portfolio.name') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </div>
                    @foreach (['buy_fee_pct' => 'buy_fee', 'sell_fee_pct' => 'sell_fee', 'dividend_tax_pct' => 'dividend_tax'] as $field => $label)
                        <div>
                            <label class="label" for="portfolio-{{ $field }}">{{ __('portfolio.'.$label) }}</label>
                            <input id="portfolio-{{ $field }}" type="text" inputmode="decimal" wire:model="portfolio.{{ $field }}" class="input tabular-nums">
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
            @unless ($portfolioForm === 'create')
                <x-empty-state icon="briefcase" :title="__('portfolio.empty_title')" data-empty>
                    <p>{{ __('portfolio.empty') }}</p>
                    <x-slot:action>
                        <button type="button" wire:click="startCreatePortfolio" class="btn" data-new-portfolio><x-icon name="plus" class="size-4" />{{ __('portfolio.new') }}</button>
                    </x-slot:action>
                </x-empty-state>
            @endunless
        @else
            @php
                // Money is never truncated: the KPI value steps down to 22px, then the grid to two columns, as amounts grow.
                $longestTotal = collect([
                    Format::rupiah($totals['market_value']),
                    Format::signedRupiah($totals['today_change']),
                    Format::signedRupiah($totals['unrealized']),
                    Format::signedRupiah($totals['total_return']),
                ])->map(fn (string $text): int => mb_strlen($text))->max();
                $kpiSize = $longestTotal <= 13 ? 'md' : 'sm';
                $kpiColumns = $longestTotal <= 14 ? 'grid-cols-4' : 'grid-cols-2';
            @endphp
            <div @class(['grid gap-5', $kpiColumns]) data-totals>
                <x-kpi-card :title="__('portfolio.totals.market_value')" :value="Format::rupiah($totals['market_value'])" :size="$kpiSize" :period="trans_choice('portfolio.holdings_count', $holdings->count(), ['count' => $holdings->count()])" accent="green" data-total="market_value">
                    <span class="text-[13px] text-muted">{{ __('portfolio.totals.cost_basis') }} <span class="whitespace-nowrap text-primary tabular-nums">{{ Format::rupiah($totals['cost_basis']) }}</span></span>
                </x-kpi-card>
                <x-kpi-card :title="__('portfolio.totals.today_change')" :size="$kpiSize" :period="__('portfolio.totals.vs_previous_close')" accent="blue" data-total="today_change">
                    <x-slot:value><x-change :value="$totals['today_change']" type="rupiah" /></x-slot:value>
                    <x-change :value="$totals['today_change_percent']" />
                </x-kpi-card>
                <x-kpi-card :title="__('portfolio.totals.unrealized')" :size="$kpiSize" :period="__('portfolio.totals.on_cost')" accent="purple" data-total="unrealized">
                    <x-slot:value><x-change :value="$totals['unrealized']" type="rupiah" /></x-slot:value>
                    <x-change :value="$totals['unrealized_percent']" />
                </x-kpi-card>
                <x-kpi-card :title="__('portfolio.totals.total_return')" :size="$kpiSize" accent="orange" data-total="total_return">
                    <x-slot:value><x-change :value="$totals['total_return']" type="rupiah" /></x-slot:value>
                    <span class="w-full text-xs leading-[18px] text-muted">{{ __('portfolio.totals.realized') }} <span class="whitespace-nowrap text-primary tabular-nums">{{ Format::signedRupiah($totals['realized']) }}</span></span>
                    <span class="w-full text-xs leading-[18px] text-muted">{{ __('portfolio.totals.dividends') }} <span class="whitespace-nowrap text-primary tabular-nums">{{ Format::rupiah($totals['dividends']) }}</span></span>
                </x-kpi-card>
            </div>

            <x-card :title="__('portfolio.chart_title')" :subtitle="__('portfolio.chart_subtitle')" data-card="value-chart">
                @if (count($chart['labels']) > 0)
                    <x-slot:actions>
                        <x-range-toggle :ranges="array_fill_keys($ranges, true)" :active="$chartRange" action="setChartRange" />
                    </x-slot:actions>
                @endif

                @if (count($chart['labels']) === 0)
                    <x-empty-state compact embedded>{{ __('portfolio.chart_empty') }}</x-empty-state>
                @else
                    <div
                        wire:ignore
                        wire:key="value-chart-{{ $selected->id }}"
                        x-data="priceChart(@js($chart))"
                        @chart-data.window="$event.detail.id === @js($this->getId()) && update($event.detail.chart)"
                        class="plot [--plot-height:260px]"
                    >
                        <canvas x-ref="canvas" role="img" aria-label="{{ __('portfolio.chart_title') }}"></canvas>
                    </div>
                    <div class="mt-4 flex items-center justify-between border-t border-line pt-3 text-xs text-subtle tabular-nums">
                        <span>{{ __('portfolio.chart_footer') }}</span>
                        <span>{{ Format::date($chart['labels'][0]) }} – {{ Format::date($chart['labels'][count($chart['labels']) - 1]) }}</span>
                    </div>
                @endif
            </x-card>

            <x-card flush :title="__('portfolio.holdings')" :subtitle="$holdings->isEmpty() ? null : trans_choice('portfolio.holdings_count', $holdings->count(), ['count' => $holdings->count()])" data-card="holdings">
                @if ($holdings->isEmpty())
                    <p class="border-t border-line px-5 py-8 text-center text-sm text-muted">{{ __('portfolio.holdings_empty') }}</p>
                @else
                    <div class="overflow-x-auto border-t border-line">
                        <table class="w-full">
                            <thead>
                                <tr class="table-head">
                                    <th scope="col" class="{{ $th }} pl-5">{{ __('portfolio.columns.stock') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.lots') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.average_cost') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.price') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.market_value') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.today') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.unrealized') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.realized') }}</th>
                                    <th scope="col" class="{{ $th }} pr-5 text-right">{{ __('portfolio.columns.dividends') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($holdings as $row)
                                    <tr wire:key="holding-{{ $row['stock']->id }}" class="table-row h-[56px]" data-holding="{{ $row['stock']->ticker }}">
                                        <td class="py-2 pr-3 pl-5">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <x-icon-tile :ticker="$row['stock']->ticker" />
                                                <div class="min-w-0">
                                                    <a href="{{ route('stocks.show', $row['stock']) }}" wire:navigate class="text-sm font-semibold text-primary hover:text-accent hover:underline">{{ $row['stock']->ticker }}</a>
                                                    <div class="max-w-[200px] truncate text-xs text-muted" title="{{ $row['stock']->name }}">{{ $row['stock']->name }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="{{ $num }} text-primary">{{ Format::number((float) $row['lots']) }}</td>
                                        <td class="{{ $num }} text-muted">{{ Format::number($row['average_cost'], 2) }}</td>
                                        <td class="{{ $num }} text-primary">{{ Format::rupiah($row['price']) }}</td>
                                        <td class="{{ $num }} font-medium text-primary">{{ Format::rupiah($row['market_value']) }}</td>
                                        <td class="{{ $num }}"><x-change :value="$row['today_change']" type="rupiah" /></td>
                                        <td class="{{ $num }}">
                                            <x-change :value="$row['unrealized']" type="rupiah" />
                                            <span class="block text-xs"><x-change :value="$row['unrealized_percent']" /></span>
                                        </td>
                                        <td class="{{ $num }}"><x-change :value="$row['realized']" type="rupiah" /></td>
                                        <td class="{{ $num }} pr-5 text-primary">{{ Format::rupiah($row['dividends']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>

            <x-card flush :title="__('portfolio.transactions')" :subtitle="__('portfolio.transactions_subtitle')" data-card="transactions">
                <x-slot:actions>
                    <button type="button" wire:click="startTransaction" class="btn btn-sm" data-add-transaction><x-icon name="plus" class="size-4" />{{ __('portfolio.add_transaction') }}</button>
                </x-slot:actions>

                @if ($transactionFormOpen)
                    <form wire:submit="saveTransaction" class="mx-5 mb-5 grid grid-cols-6 items-start gap-4 rounded-xl border border-line bg-navy-950/60 p-4" data-transaction-form>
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
                            <input id="tx-date" type="date" wire:model="transaction.traded_on" class="input tabular-nums">
                            @error('transaction.traded_on') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="tx-lots">{{ __('portfolio.columns.lots') }}</label>
                            <input id="tx-lots" type="number" min="1" step="1" wire:model="transaction.lots" class="input tabular-nums">
                            @error('transaction.lots') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="tx-price">{{ __('portfolio.price_per_share') }}</label>
                            <input id="tx-price" type="text" inputmode="decimal" wire:model="transaction.price" class="input tabular-nums">
                            @error('transaction.price') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="tx-fee">{{ __('portfolio.fee_override') }}</label>
                            <input id="tx-fee" type="text" inputmode="decimal" wire:model="transaction.fee" class="input tabular-nums" placeholder="{{ __('portfolio.fee_auto') }}">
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
                    <p class="border-t border-line px-5 py-8 text-center text-sm text-muted">{{ __('portfolio.transactions_empty') }}</p>
                @else
                    <div class="overflow-x-auto border-t border-line">
                        <table class="w-full">
                            <thead>
                                <tr class="table-head">
                                    <th scope="col" class="{{ $th }} pl-5">{{ __('portfolio.columns.date') }}</th>
                                    <th scope="col" class="{{ $th }}">{{ __('portfolio.columns.ticker') }}</th>
                                    <th scope="col" class="{{ $th }}">{{ __('portfolio.columns.type') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.lots') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.price') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.fee') }}</th>
                                    <th scope="col" class="{{ $th }} pr-5"><span class="sr-only">{{ __('portfolio.columns.actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($transactions as $row)
                                    <tr wire:key="tx-{{ $row->id }}" class="table-row" data-transaction="{{ $row->id }}">
                                        <td class="px-3 pl-5 whitespace-nowrap text-muted tabular-nums">{{ Format::date($row->traded_on) }}</td>
                                        <td class="px-3 font-semibold"><a href="{{ route('stocks.show', $row->stock) }}" wire:navigate class="text-accent hover:text-accent-hover hover:underline">{{ $row->stock->ticker }}</a></td>
                                        <td class="px-3"><x-badge :tone="$row->type->value === 'buy' ? 'positive' : 'negative'">{{ __('portfolio.types.'.$row->type->value) }}</x-badge></td>
                                        <td class="{{ $num }} text-primary">{{ Format::number((float) $row->lots) }}</td>
                                        <td class="{{ $num }} text-primary">{{ Format::rupiah((float) $row->price) }}</td>
                                        <td class="{{ $num }} text-primary">
                                            {{ Format::rupiah((float) $calculator->fee($selected, $row)) }}
                                            @if ($row->fee === null)<span class="text-xs text-subtle">{{ __('portfolio.fee_auto_tag') }}</span>@endif
                                        </td>
                                        <td class="px-3 pr-5 text-right whitespace-nowrap">
                                            <button type="button" wire:click="editTransaction({{ $row->id }})" class="btn-ghost btn-sm">{{ __('common.edit') }}</button>
                                            <button type="button" wire:click="deleteTransaction({{ $row->id }})" wire:confirm="{{ __('portfolio.delete_transaction_confirm') }}" class="btn-ghost btn-sm hover:text-negative">{{ __('common.delete') }}</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-line px-5 py-3">{{ $transactions->links('pagination.compact') }}</div>
                @endif
            </x-card>

            <x-card flush :title="__('portfolio.dividends')" :subtitle="__('portfolio.dividends_hint')" data-card="dividends">
                @if ($editingDividendId)
                    <form wire:submit="saveDividend" class="mx-5 mb-5 grid grid-cols-4 items-start gap-4 rounded-xl border border-line bg-navy-950/60 p-4" data-dividend-form>
                        <div>
                            <label class="label" for="div-shares">{{ __('portfolio.columns.shares') }}</label>
                            <input id="div-shares" type="number" min="0" step="1" wire:model="dividend.shares" class="input tabular-nums">
                            @error('dividend.shares') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="div-amount">{{ __('portfolio.columns.per_share') }}</label>
                            <input id="div-amount" type="text" inputmode="decimal" wire:model="dividend.amount_per_share" class="input tabular-nums">
                            @error('dividend.amount_per_share') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="div-tax">{{ __('portfolio.dividend_tax_override') }}</label>
                            <input id="div-tax" type="text" inputmode="decimal" wire:model="dividend.tax" class="input tabular-nums" placeholder="{{ __('portfolio.fee_auto') }}">
                            @error('dividend.tax') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex items-end gap-3 self-end">
                            <button type="submit" class="btn">{{ __('common.save') }}</button>
                            <button type="button" wire:click="cancel" class="btn-secondary">{{ __('common.cancel') }}</button>
                        </div>
                    </form>
                @endif

                @if ($dividends->isEmpty())
                    <p class="border-t border-line px-5 py-8 text-center text-sm text-muted">{{ __('portfolio.dividends_empty') }}</p>
                @else
                    <div class="overflow-x-auto border-t border-line">
                        <table class="w-full">
                            <thead>
                                <tr class="table-head">
                                    <th scope="col" class="{{ $th }} pl-5">{{ __('portfolio.columns.ex_date') }}</th>
                                    <th scope="col" class="{{ $th }}">{{ __('portfolio.columns.ticker') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.shares') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.per_share') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.gross') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.tax') }}</th>
                                    <th scope="col" class="{{ $th }} text-right">{{ __('portfolio.columns.net') }}</th>
                                    <th scope="col" class="{{ $th }}">{{ __('portfolio.columns.status') }}</th>
                                    <th scope="col" class="{{ $th }} pr-5"><span class="sr-only">{{ __('portfolio.columns.actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($dividends as $row)
                                    <tr wire:key="dividend-{{ $row->id }}" class="table-row" data-dividend="{{ $row->id }}">
                                        <td class="px-3 pl-5 whitespace-nowrap text-muted tabular-nums">{{ Format::date($row->ex_date) }}</td>
                                        <td class="px-3 font-semibold"><a href="{{ route('stocks.show', $row->stock) }}" wire:navigate class="text-accent hover:text-accent-hover hover:underline">{{ $row->stock->ticker }}</a></td>
                                        <td class="{{ $num }} text-primary">{{ Format::number((float) $row->shares) }}</td>
                                        <td class="{{ $num }} text-primary">{{ Format::number((float) $row->amount_per_share, 2) }}</td>
                                        <td class="{{ $num }} text-primary">{{ Format::rupiah((float) $row->gross) }}</td>
                                        <td class="{{ $num }} text-muted">{{ Format::rupiah((float) $row->tax) }}</td>
                                        <td class="{{ $num }} font-medium text-primary">{{ Format::rupiah((float) $row->net) }}</td>
                                        <td class="px-3"><x-badge :tone="$row->status->value === 'expected' ? 'warning' : 'accent'">{{ __('portfolio.dividend_status.'.$row->status->value) }}</x-badge></td>
                                        <td class="px-3 pr-5 text-right whitespace-nowrap">
                                            <button type="button" wire:click="editDividend({{ $row->id }})" class="btn-ghost btn-sm">{{ __('common.edit') }}</button>
                                            <button type="button" wire:click="deleteDividend({{ $row->id }})" wire:confirm="{{ __('portfolio.delete_dividend_confirm') }}" class="btn-ghost btn-sm hover:text-negative">{{ __('common.delete') }}</button>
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
</div>
