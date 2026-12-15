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
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <h2 class="text-2xl font-bold">{{ $stock->ticker }}</h2>
                    <span class="text-lg text-muted">{{ $stock->name }}</span>
                    @if ($stock->is_lq45)
                        <x-badge tone="accent" data-badge="lq45">{{ __('stock.lq45') }}</x-badge>
                    @endif
                    @unless ($stock->is_active)
                        <x-badge tone="warning" data-badge="inactive">{{ __('stock.inactive') }}</x-badge>
                    @endunless
                </div>
                @if ($stock->sector || $stock->industry)
                    <p class="mt-1 text-sm text-muted">{{ collect([$stock->sector, $stock->industry])->filter()->implode(' · ') }}</p>
                @endif
                <div class="mt-3 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <span class="text-3xl font-semibold" data-stock-price>{{ Format::rupiah($stock->price) }}</span>
                    <span class="text-sm font-medium">
                        <x-change :value="$stock->price_change" type="rupiah" />
                        (<x-change :value="$stock->price_change_percent" />)
                    </span>
                </div>
                <p class="mt-1 text-xs text-subtle" data-as-of>{{ $stock->as_of ? __('nav.as_of', ['time' => Format::asOf($stock->as_of)]) : __('stock.no_quote') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <livewire:watchlist-button :stock="$stock" />
                <a href="{{ route('compare', ['symbols' => $stock->ticker]) }}" wire:navigate class="btn-secondary">{{ __('stock.compare_with') }}</a>
            </div>
        </div>
    </x-card>

    <x-card :title="__('stock.overview')">
        <livewire:price-chart :subject="$stock" :key="'price-chart-'.$stock->ticker" />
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
