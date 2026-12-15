import {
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

Chart.register(CategoryScale, LinearScale, LineController, LineElement, PointElement, Filler, Tooltip, Legend);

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

const formatRupiah = (value) => 'Rp ' + Math.round(value).toLocaleString(locale());
const formatPercent = (value) =>
    (value > 0 ? '+' : '') + value.toLocaleString(locale(), { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';

const parseDate = (iso) => new Date(iso + 'T00:00:00');
const formatDate = (iso, options) => parseDate(iso).toLocaleDateString(locale(), options);

/**
 * Payload (built in PHP):
 *   { mode: 'price' | 'percent', labels: ['2025-01-02', ...],
 *     datasets: [{ label: 'BBCA', color: '#6fe3c5', data: [9875, null, ...] }] }
 */
function buildConfig(payload) {
    const isPercent = payload.mode === 'percent';
    const format = isPercent ? formatPercent : formatRupiah;
    const single = payload.datasets.length === 1;

    return {
        type: 'line',
        data: {
            labels: payload.labels,
            datasets: payload.datasets.map((dataset) => ({
                label: dataset.label,
                data: dataset.data,
                borderColor: dataset.color,
                backgroundColor: dataset.color + '1f',
                borderWidth: 2,
                pointRadius: 0,
                pointHoverRadius: 4,
                tension: 0.1,
                spanGaps: true,
                fill: single && !isPercent,
            })),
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
                            return formatDate(this.getLabelForValue(value), { month: 'short', year: '2-digit' });
                        },
                    },
                },
                y: {
                    grid: { color: COLORS.grid },
                    ticks: { color: COLORS.text, callback: (value) => format(value) },
                },
            },
            plugins: {
                legend: { display: payload.datasets.length > 1, labels: { color: COLORS.body, boxWidth: 12 } },
                tooltip: {
                    backgroundColor: COLORS.tooltipBg,
                    borderColor: COLORS.tooltipBorder,
                    borderWidth: 1,
                    titleColor: COLORS.title,
                    bodyColor: COLORS.body,
                    callbacks: {
                        title: (items) => formatDate(items[0].label, { day: 'numeric', month: 'short', year: 'numeric' }),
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
