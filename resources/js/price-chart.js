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

const GRID = 'rgba(148, 163, 184, 0.12)';
const TEXT = '#9ca3af';

const formatRupiah = (value) => 'Rp ' + Math.round(value).toLocaleString('en-US');
const formatPercent = (value) => (value > 0 ? '+' : '') + value.toFixed(2) + '%';

const parseDate = (iso) => new Date(iso + 'T00:00:00');
const formatDate = (iso, options) => parseDate(iso).toLocaleDateString('en-GB', options);

/**
 * Payload (built in PHP):
 *   { mode: 'price' | 'percent', labels: ['2025-01-02', ...],
 *     datasets: [{ label: 'BBCA', color: '#3b82f6', data: [9875, null, ...] }] }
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
                backgroundColor: dataset.color + '22',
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
                        color: TEXT,
                        maxTicksLimit: 6,
                        maxRotation: 0,
                        callback(value) {
                            return formatDate(this.getLabelForValue(value), { month: 'short', year: '2-digit' });
                        },
                    },
                },
                y: {
                    grid: { color: GRID },
                    ticks: { color: TEXT, callback: (value) => format(value) },
                },
            },
            plugins: {
                legend: { display: payload.datasets.length > 1, labels: { color: '#e5e7eb', boxWidth: 12 } },
                tooltip: {
                    backgroundColor: '#0f1a30',
                    borderColor: '#26355a',
                    borderWidth: 1,
                    titleColor: '#ffffff',
                    bodyColor: '#e5e7eb',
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
