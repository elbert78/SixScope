@use('App\Support\Format')
@php
    $ratios = $stock->ratios;
    $maxYear = $dividends['byYear'] === [] ? 0 : max($dividends['byYear']);
    $amount = fn (float $value): string => 'Rp '.Format::number($value, 2);
    $paymentsPerYear = $dividends['history']->countBy(fn ($event) => (int) $event->date->format('Y'));
@endphp

<div class="grid grid-cols-3 gap-5">
    <x-kpi-card :title="__('ratios.labels.dividend_yield')" :subtitle="__('stock.dividends.trailing')" :value="Format::percent($ratios?->dividend_yield)" accent="green" data-dividend="yield" />
    <x-kpi-card :title="__('ratios.labels.payout_ratio')" :subtitle="__('stock.dividends.payout_hint')" :value="Format::percent($ratios?->payout_ratio)" accent="orange" data-dividend="payout" />
    <x-kpi-card :title="__('stock.dividends.next_ex_dividend')" :subtitle="__('stock.dividends.next_hint')" :value="$dividends['next'] ? Format::date($dividends['next']) : Format::NA" accent="purple" data-dividend="next">
        <span class="text-xs text-subtle" title="{{ __('ratios.pending_source_hint') }}">{{ __('stock.dividends.payment_pending') }}</span>
    </x-kpi-card>
</div>

@if ($dividends['history']->isEmpty())
    <x-empty-state icon="banknotes" :title="__('stock.dividends.empty_title')">{{ __('stock.dividends.none', ['years' => \App\Livewire\StockShow::DIVIDEND_YEARS]) }}</x-empty-state>
@else
    <div class="grid grid-cols-2 items-start gap-5">
        <x-card :title="__('stock.dividends.history', ['years' => \App\Livewire\StockShow::DIVIDEND_YEARS])" :subtitle="__('stock.dividends.history_hint')" flush data-dividend="history">
            <table class="w-full">
                <thead>
                    <tr class="table-head">
                        <th scope="col" class="px-5 font-medium">{{ __('stock.dividends.ex_date') }}</th>
                        <th scope="col" class="px-5 text-right font-medium">{{ __('stock.dividends.amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dividends['history'] as $event)
                        <tr class="table-row" wire:key="dividend-{{ $event->id }}">
                            <td class="px-5 whitespace-nowrap text-primary tabular-nums">{{ Format::date($event->date) }}</td>
                            <td class="cell-num px-5 font-medium text-primary">{{ $amount($event->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>

        <x-card :title="__('stock.dividends.by_year')" :subtitle="__('stock.dividends.by_year_hint')" data-dividend="by-year">
            <div class="divide-y divide-line/70">
                @foreach (array_reverse($dividends['byYear'], true) as $year => $total)
                    <div class="grid grid-cols-[56px_minmax(0,1fr)_auto] items-center gap-4 py-3 first:pt-0 last:pb-0" data-year="{{ $year }}">
                        <span class="text-sm font-medium text-muted tabular-nums">{{ $year }}</span>
                        <div class="h-2 overflow-hidden rounded-full bg-navy-700" aria-hidden="true">
                            <div class="h-full rounded-full bg-accent shadow-[0_0_8px_var(--color-glow-green)]" style="width: {{ $maxYear > 0 ? round($total / $maxYear * 100, 2) : 0 }}%"></div>
                        </div>
                        <span class="text-right">
                            <span class="block text-sm font-semibold whitespace-nowrap text-primary tabular-nums">{{ $amount($total) }}</span>
                            <span class="block text-xs text-subtle">{{ trans_choice('stock.dividends.payments', $paymentsPerYear[$year] ?? 0, ['count' => $paymentsPerYear[$year] ?? 0]) }}</span>
                        </span>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>
@endif
