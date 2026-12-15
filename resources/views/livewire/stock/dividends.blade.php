@use('App\Support\Format')
@php
    $ratios = $stock->ratios;
    $maxYear = $dividends['byYear'] === [] ? 0 : max($dividends['byYear']);
    $amount = fn (float $value): string => 'Rp '.Format::number($value, 2);
@endphp

<div class="grid grid-cols-3 gap-6">
    <x-card :title="__('ratios.labels.dividend_yield')" data-dividend="yield">
        <p class="text-2xl font-bold">{{ Format::percent($ratios?->dividend_yield) }}</p>
        <p class="mt-1 text-xs text-subtle">{{ __('stock.dividends.trailing') }}</p>
    </x-card>
    <x-card :title="__('ratios.labels.payout_ratio')" data-dividend="payout">
        <p class="text-2xl font-bold">{{ Format::percent($ratios?->payout_ratio) }}</p>
    </x-card>
    <x-card :title="__('stock.dividends.next_ex_dividend')" data-dividend="next">
        <p class="text-2xl font-bold">{{ $dividends['next'] ? Format::date($dividends['next']) : Format::NA }}</p>
        <p class="mt-1 text-xs text-subtle" title="{{ __('ratios.pending_source_hint') }}">{{ __('stock.dividends.payment_pending') }}</p>
    </x-card>
</div>

@if ($dividends['history']->isEmpty())
    <x-empty-state>{{ __('stock.dividends.none', ['years' => \App\Livewire\StockShow::DIVIDEND_YEARS]) }}</x-empty-state>
@else
    <div class="grid grid-cols-2 gap-6">
        <x-card :title="__('stock.dividends.history', ['years' => \App\Livewire\StockShow::DIVIDEND_YEARS])" data-dividend="history">
            <table class="min-w-full text-sm">
                <thead class="table-head">
                    <tr>
                        <th scope="col" class="py-2 pr-4">{{ __('stock.dividends.ex_date') }}</th>
                        <th scope="col" class="py-2 text-right">{{ __('stock.dividends.amount') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-700">
                    @foreach ($dividends['history'] as $event)
                        <tr wire:key="dividend-{{ $event->id }}">
                            <td class="py-2 pr-4">{{ Format::date($event->date) }}</td>
                            <td class="py-2 text-right">{{ $amount($event->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>

        <x-card :title="__('stock.dividends.by_year')" data-dividend="by-year">
            <div class="space-y-3">
                @foreach (array_reverse($dividends['byYear'], true) as $year => $total)
                    <div data-year="{{ $year }}">
                        <div class="mb-1 flex justify-between text-sm">
                            <span class="text-muted">{{ $year }}</span>
                            <span class="font-semibold">{{ $amount($total) }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-navy-700">
                            <div class="h-full rounded-full bg-accent" style="width: {{ $maxYear > 0 ? round($total / $maxYear * 100, 2) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>
@endif
