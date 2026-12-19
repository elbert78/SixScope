/**
 * Shared Chart.js renderer for the `priceChart` Alpine component (CHART-1..4, DES-5).
 *
 * Usage (inside `wire:ignore`):
 *   <div wire:ignore x-data="priceChart(@js($payload))" @chart-data.window="update($event.detail.chart)" class="relative h-72">
 *       <canvas x-ref="canvas" role="img" aria-label="..."></canvas>
 *   </div>
 *
 * Area presentation (Home overview): add `data-presentation="area"` to the x-data element, or pass
 * `priceChart(payload, { presentation: 'area' })`. A `candlestick` payload is then drawn as the glowing close-price
 * area line instead of candles; everything else (ranges, previous close, tooltips) is unchanged.
 * The Livewire price chart opts in with `<livewire:price-chart :subject="$index" presentation="area" />`.
 *
 * All colours come from the theme's CSS custom properties (resources/css/app.css, `@theme static`); the series colours
 * in the payload come from App\Support\ChartPalette.
 */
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

const cssVar = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

// Read once per render so a theme change is picked up on the next draw.
const themeColors = () => ({
    grid: cssVar('--color-chart-grid'),
    text: cssVar('--color-subtle'),
    muted: cssVar('--color-muted'),
    primary: cssVar('--color-primary'),
    tooltipBg: cssVar('--color-raised'),
    tooltipBorder: cssVar('--color-line-strong'),
    guide: cssVar('--color-control'),
    positive: cssVar('--color-positive'),
    negative: cssVar('--color-negative'),
    neutral: cssVar('--color-muted'),
});

// Adds an alpha channel to a #rgb / #rrggbb colour; other formats are returned unchanged.
const withAlpha = (color, alpha) => {
    const hex = (color || '').trim();
    const a = Math.round(alpha * 255)
        .toString(16)
        .padStart(2, '0');
    if (/^#[0-9a-f]{3}$/i.test(hex)) {
        return '#' + [...hex.slice(1)].map((c) => c + c).join('') + a;
    }
    if (/^#[0-9a-f]{6}$/i.test(hex)) {
        return hex + a;
    }
    if (/^#[0-9a-f]{8}$/i.test(hex)) {
        return hex.slice(0, 7) + a;
    }
    return hex;
};

// Follows the page language set by the SetLocale middleware.
const locale = () => ((document.documentElement.lang || 'en').startsWith('id') ? 'id-ID' : 'en-US');

const number = (value, digits) => value.toLocaleString(locale(), { minimumFractionDigits: digits, maximumFractionDigits: digits });
const signed = (value, text) => (value > 0 ? '+' : '') + text;

// Payload unit: `percent` (comparison returns), `points` (index levels and rebased series), else `rupiah`.
const unitOf = (payload) => (payload.mode === 'percent' ? 'percent' : payload.mode === 'index' || payload.unit === 'points' ? 'points' : 'rupiah');

// Tooltip / value formatting: Rupiah whole, points and percent with 2 decimals.
const VALUE_FORMATS = {
    rupiah: (value) => 'Rp ' + number(Math.round(value), 0),
    points: (value) => number(value, 2),
    percent: (value) => signed(value, number(value, 2) + '%'),
};

// Axis ticks: the fewest decimals that represent the actual tick step exactly (50 -> 0, 2.5 -> 1, 0.25 -> 2; max 4).
const tickDigits = (ticks) => {
    const step = ticks.length > 1 ? Math.abs(ticks[1].value - ticks[0].value) : 1;
    let digits = 0;
    while (digits < 4 && Math.abs(step * 10 ** digits - Math.round(step * 10 ** digits)) > 1e-6 * 10 ** digits) {
        digits++;
    }
    return digits;
};
const TICK_FORMATS = {
    rupiah: (value, digits) => 'Rp ' + number(value, digits),
    points: (value, digits) => number(value, digits),
    percent: (value, digits) => signed(value, number(value, digits) + '%'),
};
const tickFormatter = (unit) => (value, index, ticks) => TICK_FORMATS[unit](value, tickDigits(ticks));

const TIMEZONE = 'Asia/Jakarta';

// Daily labels are `YYYY-MM-DD`; intraday labels are ISO timestamps with the Jakarta offset.
const toDate = (label) => (label.length === 10 ? new Date(label + 'T00:00:00') : new Date(label));
const formatLabel = (label, options) =>
    toDate(label).toLocaleString(locale(), label.length === 10 ? options : { ...options, timeZone: TIMEZONE });

const TIME = { hour: '2-digit', minute: '2-digit', hour12: false };
const DAY = { day: 'numeric', month: 'short' };
const MONTH_YEAR = { month: 'short', year: 'numeric' };
const FULL_DATE = { day: 'numeric', month: 'short', year: 'numeric' };

const MAX_X_TICKS = 6;
const DAY_MS = 86400000;

// X-axis label format from the actual date span of the labels: times within one day, day + month up to ~4 months,
// month + year beyond.
const xTickFormat = (labels) => {
    const span = labels.length > 1 ? toDate(labels[labels.length - 1]) - toDate(labels[0]) : 0;
    if (labels[0]?.length > 10 && span <= DAY_MS) {
        return TIME;
    }
    return span <= 120 * DAY_MS ? DAY : MONTH_YEAR;
};

// At most 6 x ticks with DISTINCT labels: the first index of each label bucket (minute, day or month), then evenly sampled.
const xTickIndices = (labels, format) => {
    const starts = [];
    let previous = null;
    labels.forEach((label, index) => {
        const text = formatLabel(label, format);
        if (text !== previous) {
            starts.push(index);
            previous = text;
        }
    });
    if (starts.length <= MAX_X_TICKS) {
        return starts;
    }
    const step = (starts.length - 1) / (MAX_X_TICKS - 1);
    return [...new Set(Array.from({ length: MAX_X_TICKS }, (unused, i) => starts[Math.round(i * step)]))];
};

// Tooltip title: date and time for intraday, "Week of <date>" for weekly candles, else the full date.
const tooltipTitle = (payload, label) => {
    if (payload.granularity === 'intraday' || label.length > 10) {
        return formatLabel(label, { ...FULL_DATE, ...TIME });
    }
    const date = formatLabel(label, FULL_DATE);
    return payload.granularity === 'weekly' && payload.weekOf ? payload.weekOf.replace(':date', date) : date;
};

const FONT = { family: "'Inter', ui-sans-serif, system-ui, sans-serif", size: 11 };

// Canvas gradient under a single line: 24% at the top, 10% at 55%, transparent at the bottom.
const areaFill = (color) => (context) => {
    const { chart } = context;
    if (!chart.chartArea) {
        return withAlpha(color, 0.1);
    }
    const gradient = chart.ctx.createLinearGradient(0, chart.chartArea.top, 0, chart.chartArea.bottom);
    gradient.addColorStop(0, withAlpha(color, 0.24));
    gradient.addColorStop(0.55, withAlpha(color, 0.1));
    gradient.addColorStop(1, withAlpha(color, 0));
    return gradient;
};

// Soft glow on one line dataset only (options.datasetIndex); fills, axes, candles and comparison series stay flat.
const glowPlugin = {
    id: 'sixscopeGlow',
    beforeDatasetDraw(chart, args, options) {
        if (options.datasetIndex === undefined || args.index !== options.datasetIndex) {
            return;
        }
        const { ctx } = chart;
        ctx.save();
        ctx.shadowColor = withAlpha(options.color, 0.3);
        ctx.shadowBlur = 8;
        ctx.shadowOffsetX = 0;
        ctx.shadowOffsetY = 0;
    },
    afterDatasetDraw(chart, args, options) {
        if (options.datasetIndex === undefined || args.index !== options.datasetIndex) {
            return;
        }
        chart.ctx.restore();
    },
};

// Vertical dashed guide at the hovered index.
const hoverGuidePlugin = {
    id: 'sixscopeHoverGuide',
    afterDatasetsDraw(chart, args, options) {
        const active = chart.tooltip?.getActiveElements?.() ?? [];
        if (active.length === 0) {
            return;
        }
        const { ctx, chartArea } = chart;
        const x = active[0].element.x;
        ctx.save();
        ctx.beginPath();
        ctx.setLineDash([3, 4]);
        ctx.lineWidth = 1;
        ctx.strokeStyle = options.color;
        ctx.moveTo(x, chartArea.top);
        ctx.lineTo(x, chartArea.bottom);
        ctx.stroke();
        ctx.restore();
    },
};

// Shared axes: no vertical gridlines, 4-5 dashed horizontal lines, <= 6 x labels, no axis borders.
const scales = (payload, colors, yExtra = {}, yTicksExtra = {}) => {
    const format = xTickFormat(payload.labels);
    const indices = xTickIndices(payload.labels, format);
    const unit = unitOf(payload);

    return {
        x: {
            grid: { display: false },
            border: { display: false },
            afterBuildTicks: (scale) => {
                // Partial months can put two distinct labels just a few sessions apart.
                const { ctx } = scale;
                const step = scale.width / Math.max(1, payload.labels.length - (scale.options.offset ? 0 : 1));
                ctx.save();
                ctx.font = `${FONT.size}px ${FONT.family}`;
                let rightEdge = -Infinity;
                scale.ticks = indices.filter((value) => {
                    const halfWidth = ctx.measureText(formatLabel(payload.labels[value], format)).width / 2;
                    const center = value * step;
                    if (center - halfWidth < rightEdge + 12) {
                        return false;
                    }
                    rightEdge = center + halfWidth;
                    return true;
                }).map((value) => ({ value }));
                ctx.restore();
            },
            ticks: {
                color: colors.text,
                font: FONT,
                autoSkip: false,
                maxRotation: 0,
                padding: 8,
                callback(value) {
                    return formatLabel(this.getLabelForValue(value), format);
                },
            },
        },
        y: {
            ...yExtra,
            grid: { color: colors.grid, drawTicks: false },
            border: { display: false, dash: [4, 5] },
            // Rupiah prices move in whole steps: keep integer ticks.
            ticks: { color: colors.text, font: FONT, padding: 10, maxTicksLimit: 6, precision: unit === 'rupiah' ? 0 : undefined, callback: tickFormatter(unit), ...yTicksExtra },
        },
    };
};

const tooltipBase = (colors) => ({
    backgroundColor: colors.tooltipBg,
    borderColor: colors.tooltipBorder,
    borderWidth: 1,
    cornerRadius: 8,
    padding: 10,
    caretSize: 0,
    titleColor: colors.muted,
    titleFont: { ...FONT, size: 12, weight: '500' },
    bodyColor: colors.primary,
    bodyFont: { ...FONT, size: 13, weight: '600' },
    boxPadding: 4,
});

// Candlesticks (CHART-2): a thin wick bar [low, high] under a body bar [min(open, close), max(open, close)],
// both on a category axis with `grouped: false` so they overlap. Weekends and holidays leave no gaps.
// Rising candles use `positive`, falling `negative`, unchanged ones stay neutral.
function buildCandlestickConfig(payload, format, colors) {
    const candles = payload.candles;
    const colorOf = (context) => {
        const candle = candles[context.dataIndex];
        if (!candle || candle.close === candle.open) {
            return colors.neutral;
        }
        return candle.close > candle.open ? colors.positive : colors.negative;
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
                    barThickness: 1.5,
                    minBarLength: 1,
                    order: 2,
                },
                {
                    label,
                    data: candles.map((candle) => [Math.min(candle.open, candle.close), Math.max(candle.open, candle.close)]),
                    backgroundColor: colorOf,
                    borderWidth: 0,
                    borderRadius: 1,
                    grouped: false,
                    barPercentage: 0.8,
                    categoryPercentage: 0.9,
                    maxBarThickness: 12,
                    minBarLength: 1,
                    order: 1,
                },
            ],
        },
        plugins: [hoverGuidePlugin],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            interaction: { mode: 'index', intersect: false },
            // Padded bounds are not round numbers, so don't print them as ticks.
            scales: scales(payload, colors, { beginAtZero: false, min: low - padding, max: high + padding }, { includeBounds: false }),
            plugins: {
                legend: { display: false },
                sixscopeHoverGuide: { color: withAlpha(colors.guide, 0.6) },
                tooltip: {
                    ...tooltipBase(colors),
                    bodyFont: { ...FONT, size: 12, weight: '500' },
                    // The wick and body overlap on one category: show a single set of values.
                    displayColors: false,
                    filter: (item) => item.datasetIndex === 1,
                    callbacks: {
                        title: (items) => tooltipTitle(payload, items[0].label),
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
 * Payload contract (built in PHP; raw users such as Compare and Portfolio pass the same keys):
 *   mode         required  'price' | 'percent' | 'index' (rebased to 100)
 *   unit         price only: 'rupiah' (default) | 'points' (index levels)
 *   granularity  required  'intraday' | 'daily' | 'weekly'  (tooltip titles: date + time / date / "Week of <date>")
 *   range        required  the active range: '1D' | '1W' | '1M' | '3M' | '6M' | '1Y' | '5Y', or null for all data
 *   labels       required  'YYYY-MM-DD' for daily/weekly; ISO timestamps with the Jakarta offset for intraday
 *   datasets     required  [{ label, color (ChartPalette hex), data: [...], reference?: true }]
 *   type?        'line' | 'candlestick', with candles?: [{ date, open, high, low, close }]
 *   weekOf?      translated "Week of :date" (__('chart.week_of')) for weekly payloads
 * X ticks are chosen from the actual label span (at most 6, all distinct); y ticks use the fewest decimals the step needs.
 * A `candlestick` payload is drawn as candles from `candles` (unless options.presentation is 'area'); anything else is a line chart.
 * A `reference` dataset (the previous close) is drawn dashed, without fill, and left out of tooltip and legend.
 * A single series is a glowing line with a gradient area; several series are plain coloured lines (comparison).
 */
function buildConfig(payload, options = {}) {
    const colors = themeColors();
    const format = VALUE_FORMATS[unitOf(payload)];
    const series = payload.datasets.filter((dataset) => !dataset.reference);
    const single = series.length === 1;
    const intraday = payload.granularity === 'intraday';

    if (payload.type === 'candlestick' && payload.candles?.length > 0 && options.presentation !== 'area') {
        return buildCandlestickConfig(payload, format, colors);
    }

    const glowIndex = single ? payload.datasets.findIndex((dataset) => !dataset.reference) : undefined;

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
                          backgroundColor: single ? areaFill(dataset.color) : dataset.color,
                          borderWidth: 2,
                          pointRadius: 0,
                          pointHoverRadius: 5,
                          pointHoverBorderWidth: 2,
                          pointHoverBorderColor: colors.primary,
                          pointHoverBackgroundColor: dataset.color,
                          tension: intraday ? 0 : 0.15,
                          spanGaps: true,
                          fill: single ? 'start' : false,
                      },
            ),
        },
        plugins: [glowPlugin, hoverGuidePlugin],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            interaction: { mode: 'index', intersect: false },
            scales: scales(payload, colors),
            plugins: {
                sixscopeGlow: single ? { datasetIndex: glowIndex, color: payload.datasets[glowIndex].color } : {},
                sixscopeHoverGuide: { color: withAlpha(colors.guide, 0.6) },
                legend: {
                    display: series.length > 1,
                    align: 'start',
                    labels: {
                        color: colors.muted,
                        font: { ...FONT, size: 12 },
                        boxWidth: 8,
                        boxHeight: 8,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        padding: 16,
                        filter: (item, data) => !data.datasets[item.datasetIndex].reference,
                    },
                },
                tooltip: {
                    ...tooltipBase(colors),
                    displayColors: !single,
                    usePointStyle: true,
                    filter: (item) => !item.dataset.reference,
                    callbacks: {
                        title: (items) => tooltipTitle(payload, items[0].label),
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
    window.Alpine.data('priceChart', (initial, settings = {}) => {
        // Kept outside the returned object so Alpine does not wrap the Chart instance in a reactive proxy.
        let chart = null;
        let options = settings;

        const render = (payload, canvas) => {
            chart?.destroy();
            chart = payload.labels.length > 0 ? new Chart(canvas, buildConfig(payload, options)) : null;
        };

        return {
            init() {
                options = { presentation: this.$el.dataset.presentation, ...settings };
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
