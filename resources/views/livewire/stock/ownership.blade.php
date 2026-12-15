@use('App\Support\Format')
@php
    $ratios = $stock->ratios;
    $freeFloat = $ratios?->shares_outstanding && $ratios->float_shares !== null
        ? $ratios->float_shares / $ratios->shares_outstanding * 100
        : null;

    $bars = [
        ['key' => 'insiders', 'value' => $ownership?->insiders_pct],
        ['key' => 'institutions', 'value' => $ownership?->institutions_pct],
        ['key' => 'institutions_float', 'value' => $ownership?->institutions_float_pct],
        ['key' => 'free_float', 'value' => $freeFloat],
    ];
@endphp

<x-card :title="__('stock.tabs.ownership')" data-card="ownership">
    <div class="space-y-5">
        @foreach ($bars as $bar)
            <div data-ownership="{{ $bar['key'] }}">
                <div class="mb-1 flex items-baseline justify-between gap-3 text-sm">
                    <span class="text-muted">{{ __('stock.ownership.'.$bar['key']) }}</span>
                    <span class="font-semibold">{{ Format::percent($bar['value']) }}</span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-navy-700" role="img" aria-label="{{ __('stock.ownership.'.$bar['key']).' '.Format::percent($bar['value']) }}">
                    @if ($bar['value'] !== null)
                        <div class="h-full rounded-full bg-accent" style="width: {{ round(max(0, min(100, $bar['value'])), 2) }}%"></div>
                    @endif
                </div>
            </div>
        @endforeach

        <div class="flex items-baseline justify-between gap-3 text-sm" data-ownership="institutions_count">
            <span class="text-muted">{{ __('stock.ownership.institutions_count') }}</span>
            <span class="font-semibold">{{ $ownership?->institutions_count === null ? Format::NA : Format::number((float) $ownership->institutions_count) }}</span>
        </div>
    </div>

    @if ($ownership?->as_of)
        <p class="mt-4 text-xs text-subtle">{{ __('stock.ratios_as_of', ['date' => Format::date($ownership->as_of)]) }}</p>
    @endif
</x-card>

<x-card :title="__('stock.ownership.pending_title')" data-pending="ownership">
    <ul class="list-inside list-disc space-y-1 text-sm text-muted">
        <li>{{ __('stock.ownership.pending_holders') }}</li>
        <li>{{ __('stock.ownership.pending_foreign') }}</li>
        <li>{{ __('stock.ownership.pending_ksei') }}</li>
    </ul>
    <p class="mt-3 text-xs text-subtle" title="{{ __('ratios.pending_source_hint') }}">{{ __('ratios.pending_source') }}: {{ __('stock.ownership.pending_note') }}</p>
</x-card>
