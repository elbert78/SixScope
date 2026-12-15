@php
    use App\Support\Format;

    $indicators = [
        [__('stock.market_cap'), Format::marketCap($stock->market_cap), $stock->market_cap, null],
        [__('stock.pe_ratio'), Format::multiple($stock->pe_ratio), $stock->pe_ratio, null],
        [__('stock.dividend_yield'), Format::percent($stock->dividend_yield), $stock->dividend_yield, null],
        [__('stock.revenue_growth'), Format::percent($stock->revenue_growth, true), $stock->revenue_growth, __('stock.revenue_growth_note')],
    ];
@endphp

<div class="space-y-6">
    <x-card>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <h2 class="text-2xl font-bold">{{ $stock->ticker }}</h2>
                    <span class="text-lg text-muted">{{ $stock->name }}</span>
                </div>
                @if ($stock->sector)
                    <p class="mt-1 text-sm text-muted">{{ $stock->sector }}</p>
                @endif
                <div class="mt-3 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <span class="text-3xl font-semibold">{{ Format::rupiah($stock->price) }}</span>
                    <span class="text-sm font-medium">
                        <x-change :value="$stock->price_change" type="rupiah" />
                        (<x-change :value="$stock->price_change_percent" />)
                    </span>
                </div>
                <p class="mt-1 text-xs text-subtle">{{ __('stock.data_as_of', ['date' => Format::date($stock->data_date)]) }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <livewire:watchlist-button :stock="$stock" />
                <a href="{{ route('compare', ['symbols' => $stock->ticker]) }}" wire:navigate class="btn-secondary">{{ __('stock.compare_with') }}</a>
            </div>
        </div>
    </x-card>

    <x-card :title="__('stock.historical_price')">
        @if (! $chart['hasPrices'])
            <x-empty-state>{{ __('stock.no_price_history') }}</x-empty-state>
        @else
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted">
                    {{ __('stock.range_change', ['range' => $chart['active'] ?? __('stock.all_data')]) }}
                    <x-change :value="$chart['change']" class="font-semibold" />
                </p>
                <x-range-toggle :ranges="$chart['availability']" :active="$chart['active']" />
            </div>

            <div wire:ignore x-data="priceChart(@js($chart['payload']))" @chart-data.window="update($event.detail.chart)" class="relative h-96">
                <canvas x-ref="canvas" role="img" aria-label="{{ __('stock.chart_label', ['ticker' => $stock->ticker]) }}"></canvas>
            </div>
        @endif
    </x-card>

    <x-card :title="__('stock.key_indicators')">
        <dl class="grid grid-cols-4 gap-4">
            @foreach ($indicators as [$label, $display, $raw, $note])
                <div class="rounded-xl border border-navy-700 bg-navy-950 p-4">
                    <dt class="text-xs text-muted">
                        {{ $label }}@if ($note) <span class="text-subtle">{{ $note }}</span>@endif
                    </dt>
                    <dd @class(['mt-1 text-lg font-semibold', 'text-subtle' => $raw === null])>
                        {{ $display }}
                        @if ($raw === null)
                            <span class="ml-1 cursor-help align-middle text-xs font-normal text-subtle" title="{{ __('stock.unavailable_hint') }}">ⓘ</span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </x-card>

    <x-card :title="__('stock.about')">
        <p class="text-sm leading-relaxed text-muted">{{ filled($stock->description) ? $stock->description : __('stock.no_description') }}</p>
    </x-card>
</div>
