// TradingView Advanced Chart widget (STK-2a). The Technical analysis tab renders a `data-tradingview` container
// (inside `wire:ignore`); the widget script is only added when that tab is on screen, and removed with it.
// The widget takes colours as rgba() strings; read them from the theme tokens so it sits on the card surface.
const tokenRgba = (name) => {
    const hex = getComputedStyle(document.documentElement).getPropertyValue(name).trim().replace('#', '');
    if (!/^([0-9a-f]{6}|[0-9a-f]{8})$/i.test(hex)) {
        return undefined;
    }
    const [r, g, b] = [0, 2, 4].map((i) => parseInt(hex.slice(i, i + 2), 16));
    const a = hex.length === 8 ? parseInt(hex.slice(6, 8), 16) / 255 : 1;
    return `rgba(${r}, ${g}, ${b}, ${Math.round(a * 1000) / 1000})`;
};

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
                backgroundColor: tokenRgba('--color-navy-900'),
                gridColor: tokenRgba('--color-chart-grid'),
                allow_symbol_change: false,
                hide_side_toolbar: false,
                support_host: 'https://www.tradingview.com',
            });

            this.$el.appendChild(script);
        },
    }));
});
