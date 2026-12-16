@use('App\Support\Format')
@php
    $change = $stock->price_change;
    $changeTone = match (true) {
        $change === null || (float) $change === 0.0 => 'border-line-strong bg-raised',
        $change > 0 => 'border-positive/25 bg-positive/10',
        default => 'border-negative/25 bg-negative/10',
    };
@endphp

{{-- The layout header carries the ticker tile, "TICKER - Company" and the breadcrumbs; this block is the quote and its actions. --}}
<div class="space-y-5">
    <section class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4" aria-label="{{ __('stock.quote_label', ['ticker' => $stock->ticker]) }}" data-stock-identity>
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                @if ($stock->sector)
                    <span class="chip" data-stock-sector>{{ $stock->sector }}</span>
                @endif
                @if ($stock->industry)
                    <span class="chip" data-stock-industry>{{ $stock->industry }}</span>
                @endif
                @if ($stock->is_lq45)
                    <x-badge tone="accent" data-badge="lq45">{{ __('stock.lq45') }}</x-badge>
                @endif
                @unless ($stock->is_active)
                    <x-badge tone="warning" data-badge="inactive">{{ __('stock.inactive') }}</x-badge>
                @endunless
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-2">
                <p class="text-[34px] leading-10 font-semibold tracking-[-0.025em] whitespace-nowrap text-primary tabular-nums" data-stock-price>{{ Format::rupiah($stock->price) }}</p>
                <p class="inline-flex h-7 items-center gap-1.5 rounded-chip border px-2.5 text-sm font-semibold {{ $changeTone }}" data-stock-change>
                    <x-change :value="$stock->price_change" type="rupiah" />
                    <span class="text-subtle" aria-hidden="true">·</span>
                    <x-change :value="$stock->price_change_percent" />
                </p>
                <p class="flex items-center gap-1.5 text-xs text-subtle tabular-nums" data-as-of>
                    <x-icon name="clock" class="size-3.5" />{{ $stock->as_of ? __('nav.as_of', ['time' => Format::asOf($stock->as_of)]) : __('stock.no_quote') }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-start gap-2">
            <livewire:watchlist-button :stock="$stock" />
            <a href="{{ route('compare', ['symbols' => $stock->ticker]) }}" wire:navigate class="btn-secondary">
                <x-icon name="scale" class="size-4 text-muted" />{{ __('stock.compare_with') }}
            </a>
            @if (\Illuminate\Support\Facades\Route::has('alerts'))
                <a href="{{ route('alerts', ['ticker' => $stock->ticker]) }}" wire:navigate class="btn-secondary" data-add-alert>
                    <x-icon name="bell" class="size-4 text-muted" />{{ __('stock.add_alert') }}
                </a>
            @endif
        </div>
    </section>

    {{-- Tabs (WAI-ARIA): roving tabindex; Left/Right/Home/End move focus and select (automatic activation). --}}
    <div
        class="tab-list"
        role="tablist"
        aria-label="{{ __('stock.tabs.label') }}"
        data-stock-tabs
        x-data="{
            move(event, step) {
                const tabs = [...event.currentTarget.querySelectorAll('[role=tab]')];
                const current = tabs.indexOf(event.target);
                if (current === -1) return;
                const next = step === 'first' ? 0 : step === 'last' ? tabs.length - 1 : (current + step + tabs.length) % tabs.length;
                tabs[next].focus();
                tabs[next].click();
            },
        }"
        @keydown.right.prevent="move($event, 1)"
        @keydown.left.prevent="move($event, -1)"
        @keydown.home.prevent="move($event, 'first')"
        @keydown.end.prevent="move($event, 'last')"
    >
        @foreach (\App\Livewire\StockShow::TABS as $tabKey)
            <button
                type="button"
                role="tab"
                id="stock-tab-{{ $tabKey }}"
                aria-controls="stock-tabpanel"
                wire:click="setTab('{{ $tabKey }}')"
                wire:key="tab-{{ $tabKey }}"
                data-tab="{{ $tabKey }}"
                aria-selected="{{ $activeTab === $tabKey ? 'true' : 'false' }}"
                tabindex="{{ $activeTab === $tabKey ? '0' : '-1' }}"
                @class(['tab focus-ring-inset', 'tab-active' => $activeTab === $tabKey])
            >{{ __('stock.tabs.'.$tabKey) }}</button>
        @endforeach
    </div>

    <div role="tabpanel" id="stock-tabpanel" aria-labelledby="stock-tab-{{ $activeTab }}" data-tab-panel="{{ $activeTab }}" class="space-y-5" wire:loading.class="opacity-60" wire:target="setTab">
        @switch($activeTab)
            @case('valuation')
                @include('livewire.stock.valuation')
                @break
            @case('financials')
                @include('livewire.stock.financials')
                @break
            @case('ownership')
                @include('livewire.stock.ownership')
                @break
            @case('dividends')
                @include('livewire.stock.dividends')
                @break
            @case('technical')
                @include('livewire.stock.technical')
                @break
            @case('news')
                @include('livewire.stock.news')
                @break
            @default
                @include('livewire.stock.overview')
        @endswitch
    </div>
</div>
