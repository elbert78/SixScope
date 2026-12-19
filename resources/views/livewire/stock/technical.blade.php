{{-- Technical analysis (STK-2a): the TradingView Advanced Chart widget, built by resources/js/tradingview.js. --}}
<x-card :title="__('stock.technical.title')" :subtitle="__('stock.technical.subtitle', ['ticker' => $stock->ticker])" data-card="technical">
    <p class="mb-4 flex items-start gap-2.5 rounded-xl border border-chart-blue/30 bg-chart-blue/8 px-3.5 py-3 text-[13px] leading-5 text-muted" data-tradingview-note>
        <x-icon name="information" class="mt-px size-[18px] shrink-0 text-chart-blue" />
        <span>{{ __('stock.technical.delay_note') }}</span>
    </p>

    {{-- The widget script sets height: 100% on its container, so the 640px lives on this wrapper. --}}
    <div class="h-[640px]" data-tradingview-frame>
        <div
            wire:ignore
            x-data="tradingViewWidget"
            class="tradingview-widget-container h-full w-full [&>iframe]:overflow-hidden [&>iframe]:rounded-control [&>iframe]:border [&>iframe]:border-line"
            data-tradingview
            data-src="{{ $tradingView['src'] }}"
            data-symbol="{{ $tradingView['symbol'] }}"
            data-interval="{{ $tradingView['interval'] }}"
            data-theme="{{ $tradingView['theme'] }}"
            data-timezone="{{ $tradingView['timezone'] }}"
            data-locale="{{ $tradingView['locale'] }}"
        >
            <div class="tradingview-widget-container__widget h-[calc(100%-2rem)] w-full overflow-hidden rounded-control border border-line"></div>
            <div class="tradingview-widget-copyright flex h-8 items-end gap-1 text-xs text-subtle">
                <a href="https://www.tradingview.com/symbols/IDX-{{ $stock->ticker }}/" rel="noopener nofollow" target="_blank" class="inline-flex items-center gap-1 text-muted hover:text-accent">{{ __('stock.technical.chart_link', ['ticker' => $stock->ticker]) }}<x-icon name="external-link" class="size-3" /></a>
                <span>{{ __('stock.technical.by_tradingview') }}</span>
            </div>
        </div>
    </div>
</x-card>
