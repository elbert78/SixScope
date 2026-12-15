// TradingView Advanced Chart widget (STK-2a). The Technical analysis tab renders a `data-tradingview` container
// (inside `wire:ignore`); the widget script is only added when that tab is on screen, and removed with it.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('tradingViewWidget', () => ({
        init() {
            const { src, symbol, interval, theme, timezone, locale } = this.$el.dataset;
            const script = document.createElement('script');

            script.type = 'text/javascript';
            script.src = src;
            script.async = true;
            // The widget script reads its own text as its JSON config.
            script.text = JSON.stringify({
                autosize: true,
                symbol,
                interval,
                timezone,
                theme,
                locale,
                style: '1',
                allow_symbol_change: false,
                hide_side_toolbar: false,
                support_host: 'https://www.tradingview.com',
            });

            this.$el.appendChild(script);
        },
    }));
});
