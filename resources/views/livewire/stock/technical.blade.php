{{-- Technical analysis (STK-2a): the TradingView Advanced Chart widget, built by resources/js/tradingview.js. --}}
<x-card :title="__('stock.tabs.technical')" data-card="technical">
    <p class="mb-4 text-sm text-muted" data-tradingview-note>{{ __('stock.technical.delay_note') }}</p>

    <div
        wire:ignore
        x-data="tradingViewWidget"
        class="tradingview-widget-container h-[640px] w-full"
        data-tradingview
        data-src="{{ $tradingView['src'] }}"
        data-symbol="{{ $tradingView['symbol'] }}"
        data-interval="{{ $tradingView['interval'] }}"
        data-theme="{{ $tradingView['theme'] }}"
        data-timezone="{{ $tradingView['timezone'] }}"
        data-locale="{{ $tradingView['locale'] }}"
    >
        <div class="tradingview-widget-container__widget h-[calc(100%-1.5rem)] w-full"></div>
        <div class="tradingview-widget-copyright h-6 text-xs text-subtle">
            <a href="https://www.tradingview.com/symbols/IDX-{{ $stock->ticker }}/" rel="noopener nofollow" target="_blank" class="hover:text-white">{{ __('stock.technical.chart_link', ['ticker' => $stock->ticker]) }}</a>
            <span>{{ __('stock.technical.by_tradingview') }}</span>
        </div>
    </div>
</x-card>
