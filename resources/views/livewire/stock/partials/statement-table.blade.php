{{-- A statement table: periods as columns, line items as rows; gaps and unknown periods show N/A. --}}
@use('App\Support\Format')

@if ($periods === [] || $rows === [])
    <p class="text-sm text-muted">{{ __('stock.financials.no_rows') }}</p>
@else
    <table class="min-w-full text-sm">
        <thead class="table-head">
            <tr>
                <th scope="col" class="py-2 pr-4">{{ __('stock.financials.line_item') }}</th>
                @foreach ($periods as $period)
                    <th scope="col" class="whitespace-nowrap px-4 py-2 text-right">{{ Format::date($period) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-navy-700">
            @foreach ($rows as $row)
                <tr data-line-item="{{ $row['item'] }}">
                    <th scope="row" class="py-2 pr-4 text-left font-medium text-muted">{{ $row['label'] }}</th>
                    @foreach ($periods as $period)
                        <td class="whitespace-nowrap px-4 py-2 text-right">{{ Format::marketCap($row['values'][$period] ?? null) }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
