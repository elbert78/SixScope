@use('App\Support\Format')
@use('App\Support\RatioCatalog')
@php
    /** Items with no free source yet (PRD section 11), shown as N/A with a Pending source note. */
    $pendingItems = [
        'growth' => ['revenue_cagr'],
        'health' => $stock->isBank() ? ['bank_ratios'] : [],
    ];

    /** Key stats in three columns of two groups; Trading sits beside the chart. */
    $columns = [['valuation', 'per_share'], ['profitability', 'growth'], ['health', 'dividend']];

    /** 52-week range: drawn only when the low, the high and today's price are all known. */
    $rangeLow = RatioCatalog::value($stock, 'week52_low');
    $rangeHigh = RatioCatalog::value($stock, 'week52_high');
    $price = $stock->price;
    $showRange = $rangeLow !== null && $rangeHigh !== null && $price !== null && $rangeHigh > $rangeLow;
    $rangePosition = $showRange ? round(max(0, min(100, ($price - $rangeLow) / ($rangeHigh - $rangeLow) * 100)), 2) : null;
@endphp

<div class="grid grid-cols-[minmax(0,1fr)_340px] gap-5">
    {{-- The plot grows to match the Trading card beside it (min 240px). --}}
    <x-card :title="__('stock.price_chart')" class="flex flex-col" data-card="price-chart">
        <div class="flex min-h-0 flex-1 flex-col">
            <livewire:price-chart :subject="$stock" grow :key="'price-chart-'.$stock->ticker" />
        </div>
    </x-card>

    <x-card :title="__('ratios.groups.trading')" data-stat-group="trading">
        @if ($showRange)
            <div class="mb-4" data-week52-range>
                <div class="mb-2 flex items-baseline justify-between text-xs text-subtle">
                    <span>{{ __('stock.week52_range') }}</span>
                    <span class="tabular-nums">{{ Format::number($rangePosition, 0) }}%</span>
                </div>
                <div class="relative h-1.5 rounded-full bg-navy-700" role="img" aria-label="{{ __('stock.week52_range_label', ['low' => Format::rupiah($rangeLow), 'high' => Format::rupiah($rangeHigh), 'price' => Format::rupiah($price)]) }}">
                    <span class="absolute inset-y-0 left-0 rounded-full bg-accent/30" style="width: {{ $rangePosition }}%"></span>
                    <span class="absolute top-1/2 size-3 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-navy-900 bg-accent shadow-[0_0_10px_var(--color-glow-green)]" style="left: {{ $rangePosition }}%"></span>
                </div>
                <dl class="mt-2 flex items-start justify-between text-xs">
                    <div data-stat="week52_low">
                        <dt class="text-subtle">{{ RatioCatalog::label('week52_low') }}</dt>
                        <dd class="font-semibold text-primary tabular-nums">{{ RatioCatalog::format('week52_low', $rangeLow) }}</dd>
                    </div>
                    <div class="text-right" data-stat="week52_high">
                        <dt class="text-subtle">{{ RatioCatalog::label('week52_high') }}</dt>
                        <dd class="font-semibold text-primary tabular-nums">{{ RatioCatalog::format('week52_high', $rangeHigh) }}</dd>
                    </div>
                </dl>
            </div>
        @endif

        <dl class="grid grid-cols-2 gap-x-5">
            @foreach (RatioCatalog::inGroup('trading') as $key)
                @continue($showRange && in_array($key, ['week52_low', 'week52_high'], true))
                @include('livewire.stock.partials.stat', ['key' => $key, 'variant' => 'tile'])
            @endforeach
        </dl>
    </x-card>
</div>

<x-card :title="__('stock.key_stats')" data-card="key-stats">
    @if ($stock->ratios?->as_of)
        <x-slot:actions>
            <span class="chip tabular-nums" data-ratios-as-of>{{ __('stock.ratios_as_of', ['date' => Format::date($stock->ratios->as_of)]) }}</span>
        </x-slot:actions>
    @endif

    <div class="grid grid-cols-3 gap-x-8 gap-y-6">
        @foreach ($columns as $column)
            <div class="space-y-6">
                @foreach ($column as $group)
                    <section data-stat-group="{{ $group }}">
                        <h3 class="mb-1 flex items-center gap-2 text-xs font-semibold tracking-wide text-subtle uppercase">
                            <span class="size-1.5 rounded-full bg-accent shadow-[0_0_6px_var(--color-glow-green)]" aria-hidden="true"></span>{{ __('ratios.groups.'.$group) }}
                        </h3>
                        <dl>
                            @foreach (RatioCatalog::inGroup($group) as $key)
                                @include('livewire.stock.partials.stat', ['key' => $key, 'variant' => 'row'])
                            @endforeach
                            @foreach ($pendingItems[$group] ?? [] as $pending)
                                <div class="flex min-h-9 items-baseline justify-between gap-3 border-b border-dashed border-line/80 py-2" data-pending="{{ $pending }}">
                                    <dt class="text-[13px] text-muted">{{ __('ratios.'.$pending) }}</dt>
                                    <dd class="flex items-center gap-2 text-sm font-medium whitespace-nowrap text-subtle" title="{{ __('ratios.pending_source_hint') }}">
                                        {{ Format::NA }}
                                        <span class="chip !h-5 !px-1.5 !text-[11px]">{{ __('ratios.pending_source') }}</span>
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endforeach
            </div>
        @endforeach
    </div>
</x-card>

<x-card :title="__('stock.about')" data-card="about">
    <p class="max-w-[80ch] text-sm leading-relaxed text-muted">{{ filled($stock->description) ? $stock->description : __('stock.no_description') }}</p>
</x-card>
