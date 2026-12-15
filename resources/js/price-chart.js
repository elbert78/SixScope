import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, LineController, LineElement, PointElement, Filler, Tooltip, Legend);

// Token hex values from resources/css/app.css (DES-5).
const COLORS = {
    grid: 'rgba(154, 167, 189, 0.12)', // muted
    text: '#9aa7bd', // muted
    tooltipBg: '#0f1a30', // navy-900
    tooltipBorder: '#26355a', // line-strong
    title: '#ffffff',
    body: '#9aa7bd',
};

// Follows the page language set by the SetLocale middleware.
const locale = () => ((document.documentElement.lang || 'en').startsWith('id') ? 'id-ID' : 'en-US');

// Candle colours come from the `positive` and `negative` tokens (CSS variables), falling back to their app.css values.
const cssColor = (name, fallback) =>
    getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;

const formatRupiah = (value) => 'Rp ' + Math.round(value).toLocaleString(locale());
const formatIndex = (value) => value.toLocaleString(locale(), { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const formatPercent = (value) =>
    (value > 0 ? '+' : '') + value.toLocaleString(locale(), { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';

const TIMEZONE = 'Asia/Jakarta';

// Daily labels are `YYYY-MM-DD`; intraday labels are ISO timestamps with the Jakarta offset.
const toDate = (label) => (label.length === 10 ? new Date(label + 'T00:00:00') : new Date(label));
const formatLabel = (label, options) =>
    toDate(label).toLocaleString(locale(), label.length === 10 ? options : { ...options, timeZone: TIMEZONE });

const TIME = { hour: '2-digit', minute: '2-digit', hour12: false };
const DAY = { day: 'numeric', month: 'short' };
const MONTH_YEAR = { month: 'short', year: '2-digit' };
const FULL_DATE = { day: 'numeric', month: 'short', year: 'numeric' };

// X-axis tick format per range: 1D shows times, 1W and short ranges show days, long ranges months.
const tickOptions = (payload) =>
    ({ '1D': TIME, '1W': DAY, '1M': DAY, '3M': DAY, '6M': MONTH_YEAR })[payload.range] ?? MONTH_YEAR;

// Gradient area fill under the line, from the series colour to transparent.
const areaFill = (color) => (context) => {
    const { chart } = context;
    if (!chart.chartArea) {
        return color + '1f';
    }
    const gradient = chart.ctx.createLinearGradient(0, chart.chartArea.top, 0, chart.chartArea.bottom);
    gradient.addColorStop(0, color + '40');
    gradient.addColorStop(1, color + '00');
    return gradient;
};

// Candlesticks (CHART-2): a thin wick bar [low, high] under a body bar [min(open, close), max(open, close)],
// both on a category axis with `grouped: false` so they overlap. Weekends and holidays leave no gaps.
function buildCandlestickConfig(payload, format) {
    const candles = payload.candles;
    const up = cssColor('--color-positive', '#3ddc6b');
    const down = cssColor('--color-negative', '#f87171');
    const colorOf = (context) => {
        const candle = candles[context.dataIndex];
        return candle && candle.close >= candle.open ? up : down;
    };
    const low = Math.min(...candles.map((candle) => candle.low));
    const high = Math.max(...candles.map((candle) => candle.high));
    const padding = (high - low || Math.abs(high) || 1) * 0.05;
    const label = payload.datasets.find((dataset) => !dataset.reference)?.label ?? '';

    return {
        type: 'bar',
        data: {
            labels: payload.labels,
            datasets: [
                {
                    label,
                    data: candles.map((candle) => [candle.low, candle.high]),
                    backgroundColor: colorOf,
                    borderWidth: 0,
                    grouped: false,
                    barThickness: 2,
                    minBarLength: 1,
                    order: 2,
                },
                {
                    label,
                    data: candles.map((candle) => [Math.min(candle.open, candle.close), Math.max(candle.open, candle.close)]),
                    backgroundColor: colorOf,
                    borderWidth: 0,
                    grouped: false,
                    barPercentage: 0.8,
                    categoryPercentage: 0.9,
                    maxBarThickness: 14,
                    minBarLength: 1,
                    order: 1,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: COLORS.text,
                        maxTicksLimit: 6,
                        maxRotation: 0,
                        callback(value) {
                            return formatLabel(this.getLabelForValue(value), tickOptions(payload));
                        },
                    },
                },
                y: {
                    beginAtZero: false,
                    min: low - padding,
                    max: high + padding,
                    grid: { color: COLORS.grid },
                    // Padded bounds are not round numbers, so don't print them as ticks.
                    ticks: { color: COLORS.text, includeBounds: false, callback: (value) => format(value) },
                },
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: COLORS.tooltipBg,
                    borderColor: COLORS.tooltipBorder,
                    borderWidth: 1,
                    titleColor: COLORS.title,
                    bodyColor: COLORS.body,
                    // The wick and body overlap on one category: show a single set of values.
                    displayColors: false,
                    filter: (item) => item.datasetIndex === 1,
                    callbacks: {
                        title: (items) => formatLabel(items[0].label, FULL_DATE),
                        label: (item) => {
                            const candle = candles[item.dataIndex];
                            return [
                                'O ' + format(candle.open),
                                'H ' + format(candle.high),
                                'L ' + format(candle.low),
                                'C ' + format(candle.close),
                            ];
                        },
                    },
                },
            },
        },
    };
}

/**
 * Payload (built in PHP):
 *   { mode: 'price' | 'percent' | 'index' (rebased to 100), granularity?: 'daily' | 'intraday', range?: '1D' | ..., labels: [...],
 *     datasets: [{ label, color, data: [...], reference?: true }],
 *     type?: 'line' | 'candlestick', candles?: [{ date, open, high, low, close }] }
 * A `candlestick` payload is drawn as candles from `candles`; anything else is a line chart.
 * A `reference` dataset (the previous close) is drawn dashed, without fill, and left out of tooltip and legend.
 */
function buildConfig(payload) {
    const isPrice = payload.mode === 'price';
    const format = { percent: formatPercent, index: formatIndex }[payload.mode] ?? (payload.unit === 'points' ? formatIndex : formatRupiah);
    const series = payload.datasets.filter((dataset) => !dataset.reference);
    const single = series.length === 1;
    const intraday = payload.granularity === 'intraday';

    if (payload.type === 'candlestick' && payload.candles?.length > 0) {
        return buildCandlestickConfig(payload, format);
    }

    return {
        type: 'line',
        data: {
            labels: payload.labels,
            datasets: payload.datasets.map((dataset) =>
                dataset.reference
                    ? {
                          label: dataset.label,
                          data: dataset.data,
                          reference: true,
                          borderColor: dataset.color,
                          borderWidth: 1,
                          borderDash: [6, 4],
                          pointRadius: 0,
                          pointHoverRadius: 0,
                          fill: false,
                      }
                    : {
                          label: dataset.label,
                          data: dataset.data,
                          borderColor: dataset.color,
                          backgroundColor: single && isPrice ? areaFill(dataset.color) : dataset.color + '1f',
                          borderWidth: 2,
                          pointRadius: 0,
                          pointHoverRadius: 4,
                          tension: intraday ? 0 : 0.1,
                          spanGaps: true,
                          fill: single && isPrice ? 'origin' : false,
                      },
            ),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: COLORS.text,
                        maxTicksLimit: 6,
                        maxRotation: 0,
                        callback(value) {
                            return formatLabel(this.getLabelForValue(value), tickOptions(payload));
                        },
                    },
                },
                y: {
                    grid: { color: COLORS.grid },
                    ticks: { color: COLORS.text, callback: (value) => format(value) },
                },
            },
            plugins: {
                legend: { display: series.length > 1, labels: { color: COLORS.body, boxWidth: 12, filter: (item, data) => !data.datasets[item.datasetIndex].reference } },
                tooltip: {
                    backgroundColor: COLORS.tooltipBg,
                    borderColor: COLORS.tooltipBorder,
                    borderWidth: 1,
                    titleColor: COLORS.title,
                    bodyColor: COLORS.body,
                    filter: (item) => !item.dataset.reference,
                    callbacks: {
                        title: (items) => formatLabel(items[0].label, intraday ? { ...FULL_DATE, ...TIME } : FULL_DATE),
                        label: (item) =>
                            item.parsed.y === null
                                ? null
                                : (single ? '' : item.dataset.label + ': ') + format(item.parsed.y),
                    },
                },
            },
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('priceChart', (initial) => {
        // Kept outside the returned object so Alpine does not wrap the Chart instance in a reactive proxy.
        let chart = null;

        const render = (payload, canvas) => {
            chart?.destroy();
            chart = payload.labels.length > 0 ? new Chart(canvas, buildConfig(payload)) : null;
        };

        return {
            init() {
                render(initial, this.$refs.canvas);
            },

            // Called when Livewire dispatches the `chart-data` browser event.
            update(payload) {
                if (payload) {
                    render(payload, this.$refs.canvas);
                }
            },

            destroy() {
                chart?.destroy();
                chart = null;
            },
        };
    });
});
