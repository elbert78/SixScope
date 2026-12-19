@php
    /** Subtotal lines per statement, drawn stronger. */
    $subtotals = [
        'income' => ['gross_profit', 'operating_income', 'ebit', 'income_before_tax', 'net_income'],
        'balance' => ['total_current_assets', 'total_assets', 'total_current_liabilities', 'total_liab', 'total_equity'],
        'cashflow' => ['operating_cash_flow', 'change_in_cash'],
    ];
@endphp

@if (! $financials['hasData'])
    <x-empty-state icon="document" :title="__('stock.financials.empty_title')">{{ __('stock.financials.no_data') }}</x-empty-state>
@else
    <x-card :title="__('stock.financials.annual')" :subtitle="__('stock.financials.units')" flush data-financials="annual">
        @include('livewire.stock.partials.statement-table', ['periods' => $financials['annual']['periods'], 'rows' => $financials['annual']['rows'], 'subtotals' => []])
        <p class="flex items-center gap-2 border-t border-line px-5 py-3 text-xs text-subtle" data-pending="revenue_cagr" title="{{ __('ratios.pending_source_hint') }}">
            <x-icon name="information" class="size-4" />{{ __('stock.financials.revenue_cagr_pending') }}
        </p>
    </x-card>

    @foreach (\App\Livewire\StockShow::STATEMENTS as $statement)
        <x-card :title="__('stock.financials.'.$statement)" :subtitle="__('stock.financials.quarterly').' · '.__('stock.financials.units')" flush data-financials="{{ $statement }}">
            @include('livewire.stock.partials.statement-table', [
                'periods' => $financials['quarterly'][$statement]['periods'],
                'rows' => $financials['quarterly'][$statement]['rows'],
                'subtotals' => $subtotals[$statement],
            ])
        </x-card>
    @endforeach
@endif
