@use('App\Support\Format')
@use('App\Support\RatioCatalog')
@php
    /** Items with no free source yet (PRD section 11), shown as N/A with a Pending source note. */
    $pendingItems = [
        'growth' => ['revenue_cagr'],
        'health' => $stock->isBank() ? ['bank_ratios'] : [],
    ];
@endphp

<x-card :title="__('stock.overview')">
    <livewire:price-chart :subject="$stock" :key="'price-chart-'.$stock->ticker" />
</x-card>

<x-card :title="__('stock.key_stats')" data-card="key-stats">
    <div class="space-y-6">
        @foreach (RatioCatalog::GROUPS as $group)
            <section data-stat-group="{{ $group }}">
                <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-accent">{{ __('ratios.groups.'.$group) }}</h3>
                <dl class="grid grid-cols-4 gap-4">
                    @foreach (RatioCatalog::inGroup($group) as $key)
                        @php
                            $value = RatioCatalog::value($stock, $key);
                            $applies = RatioCatalog::appliesTo($stock, $key);
                        @endphp
                        <div class="rounded-xl border border-navy-700 bg-navy-950 p-4" data-stat="{{ $key }}">
                            <dt class="text-xs text-muted">{{ RatioCatalog::label($key) }}</dt>
                            <dd @class(['mt-1 text-lg font-semibold', 'text-subtle' => $value === null || ! $applies])>
                                @if (! $applies)
                                    <span title="{{ __('ratios.na_for_banks_hint') }}">{{ __('ratios.na_for_banks') }}</span>
                                @else
                                    {{ RatioCatalog::format($key, $value) }}
                                    @if ($value === null)
                                        <span class="ml-1 cursor-help align-middle text-xs font-normal text-subtle" title="{{ __('ratios.unavailable_hint') }}">ⓘ</span>
                                    @endif
                                @endif
                            </dd>
                        </div>
                    @endforeach
                    @foreach ($pendingItems[$group] ?? [] as $pending)
                        <div class="rounded-xl border border-dashed border-navy-700 bg-navy-950 p-4" data-pending="{{ $pending }}">
                            <dt class="text-xs text-muted">{{ __('ratios.'.$pending) }}</dt>
                            <dd class="mt-1 text-lg font-semibold text-subtle" title="{{ __('ratios.pending_source_hint') }}">
                                {{ Format::NA }}
                                <span class="ml-1 text-xs font-normal">{{ __('ratios.pending_source') }}</span>
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>
    @if ($stock->ratios?->as_of)
        <p class="mt-4 text-xs text-subtle" data-ratios-as-of>{{ __('stock.ratios_as_of', ['date' => Format::date($stock->ratios->as_of)]) }}</p>
    @endif
</x-card>

<x-card :title="__('stock.about')">
    <p class="text-sm leading-relaxed text-muted">{{ filled($stock->description) ? $stock->description : __('stock.no_description') }}</p>
</x-card>
