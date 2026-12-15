@use('App\Support\Format')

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
                @if (\Illuminate\Support\Facades\Route::has('alerts'))
                    <a href="{{ route('alerts', ['ticker' => $stock->ticker]) }}" wire:navigate class="btn-secondary" data-add-alert>{{ __('stock.add_alert') }}</a>
                @endif
            </div>
        </div>
    </x-card>

    <nav class="flex gap-1 border-b border-navy-700" role="tablist" aria-label="{{ __('stock.tabs.label') }}" data-stock-tabs>
        @foreach (\App\Livewire\StockShow::TABS as $tabKey)
            <button
                type="button"
                role="tab"
                wire:click="setTab('{{ $tabKey }}')"
                wire:key="tab-{{ $tabKey }}"
                data-tab="{{ $tabKey }}"
                aria-selected="{{ $activeTab === $tabKey ? 'true' : 'false' }}"
                @class([
                    '-mb-px border-b-2 px-4 py-2.5 text-sm font-medium transition',
                    'border-accent text-white' => $activeTab === $tabKey,
                    'border-transparent text-muted hover:text-white' => $activeTab !== $tabKey,
                ])
            >{{ __('stock.tabs.'.$tabKey) }}</button>
        @endforeach
    </nav>

    <div role="tabpanel" data-tab-panel="{{ $activeTab }}" class="space-y-6">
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
