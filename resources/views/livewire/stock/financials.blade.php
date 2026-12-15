@use('App\Support\Format')

@if (! $financials['hasData'])
    <x-empty-state>{{ __('stock.financials.no_data') }}</x-empty-state>
@else
    <x-card :title="__('stock.financials.annual')" data-financials="annual">
        <div class="-mx-5 overflow-x-auto px-5">
            @include('livewire.stock.partials.statement-table', ['periods' => $financials['annual']['periods'], 'rows' => $financials['annual']['rows']])
        </div>
        <p class="mt-3 text-xs text-subtle" data-pending="revenue_cagr" title="{{ __('ratios.pending_source_hint') }}">{{ __('stock.financials.revenue_cagr_pending') }}</p>
    </x-card>

    @foreach (\App\Livewire\StockShow::STATEMENTS as $statement)
        <x-card :title="__('stock.financials.'.$statement).' · '.__('stock.financials.quarterly')" data-financials="{{ $statement }}">
            <div class="-mx-5 overflow-x-auto px-5">
                @include('livewire.stock.partials.statement-table', ['periods' => $financials['quarterly'][$statement]['periods'], 'rows' => $financials['quarterly'][$statement]['rows']])
            </div>
        </x-card>
    @endforeach
@endif
