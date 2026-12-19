{{--
    A statement table: periods as columns, line items as rows; gaps and unknown periods show N/A.
    Fixed column widths keep the periods aligned from card to card; the line-item column stays put when the table scrolls.
    Expects $periods, $rows and $subtotals (line items drawn as subtotal rows).
--}}
@use('App\Support\Format')
@php
    $subtotals ??= [];
    $columns = max(count($periods), \App\Livewire\StockShow::QUARTERS);
@endphp

@if ($periods === [] || $rows === [])
    <p class="px-5 pb-5 text-sm text-subtle">{{ __('stock.financials.no_rows') }}</p>
@else
    <div class="overflow-x-auto rounded-b-card">
        <table class="w-full min-w-[720px] table-fixed text-[13px]">
            <colgroup>
                <col class="w-[30%]">
                @for ($i = 0; $i < $columns; $i++)
                    <col>
                @endfor
            </colgroup>
            <thead>
                <tr class="table-head">
                    <th scope="col" class="sticky left-0 z-[1] bg-navy-900 px-5 font-medium">{{ __('stock.financials.line_item') }}</th>
                    @foreach ($periods as $period)
                        <th scope="col" class="px-5 text-right font-medium whitespace-nowrap tabular-nums">{{ Format::date($period) }}</th>
                    @endforeach
                    @for ($i = count($periods); $i < $columns; $i++)
                        <th scope="col" aria-hidden="true"></th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    @php
                        $isSubtotal = in_array($row['item'], $subtotals, true);
                        /** Every cell, the pinned one included, carries the same opaque fill and hover, so they never drift apart. */
                        $cellFill = ($isSubtotal ? 'bg-navy-800' : 'bg-navy-900').' transition-colors group-hover:bg-hover';
                    @endphp
                    <tr class="table-row group hover:!bg-transparent" data-line-item="{{ $row['item'] }}">
                        <th scope="row" @class([
                            'sticky left-0 z-[1] truncate px-5 text-left',
                            $cellFill,
                            'font-normal text-muted' => ! $isSubtotal,
                            'font-semibold text-primary' => $isSubtotal,
                        ]) title="{{ $row['label'] }}">{{ $row['label'] }}</th>
                        @foreach ($periods as $period)
                            @php $value = $row['values'][$period] ?? null; @endphp
                            <td @class([
                                'cell-num px-5',
                                $cellFill,
                                'text-subtle' => $value === null,
                                'text-negative' => $value !== null && $value < 0,
                                'font-semibold text-primary' => $isSubtotal && $value !== null && $value >= 0,
                                'text-primary' => ! $isSubtotal && $value !== null && $value >= 0,
                                'font-semibold' => $isSubtotal,
                            ])>{{ Format::marketCap($value) }}</td>
                        @endforeach
                        @for ($i = count($periods); $i < $columns; $i++)
                            <td class="{{ $cellFill }}" aria-hidden="true"></td>
                        @endfor
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
