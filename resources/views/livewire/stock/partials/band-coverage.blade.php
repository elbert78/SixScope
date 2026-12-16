{{-- Coverage of a valuation history band: observation count and first and last dates. Expects $history. --}}
@use('App\Support\Format')
<p class="mt-3 flex items-center gap-1.5 text-xs text-subtle tabular-nums" data-history-years>
    <x-icon name="clock" class="size-3.5 shrink-0" />{{ $history['points'] === 1 ? Format::date($history['from']) : __('stock.valuation.covers', ['count' => Format::number((float) $history['points']), 'from' => Format::date($history['from']), 'to' => Format::date($history['to'])]) }}
</p>
