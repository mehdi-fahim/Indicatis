import { Controller } from '@hotwired/stimulus';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

const COLORS = {
    brand: '#2b56c4',
    brandLight: 'rgba(43, 86, 196, 0.12)',
    ok: '#10906a',
    teal: '#0d7377',
    cyan: '#17a2b8',
    warn: '#c07806',
    gold: '#c9a227',
    alert: '#c8342f',
    accent: '#c9a227',
    ink400: '#8895ab',
    purple: '#6b4fc7',
    orange: '#e07b00',
};

const palette = [COLORS.brand, COLORS.ok, COLORS.warn, COLORS.alert, COLORS.accent, COLORS.purple, COLORS.orange, COLORS.cyan];

const valueLabelsPlugin = {
    id: 'valueLabels',
    afterDatasetsDraw(chart) {
        if (chart.config.options?.plugins?.valueLabels === false) {
            return;
        }

        const { ctx, chartArea } = chart;
        const type = chart.config.type;
        const pluginOptions = chart.config.options?.plugins?.valueLabels;
        const labelFilter = typeof pluginOptions?.filter === 'function' ? pluginOptions.filter : null;

        if (!chartArea || type === 'doughnut') {
            return;
        }

        ctx.save();
        ctx.fillStyle = '#505d72';
        ctx.font = '600 10px "Plus Jakarta Sans", sans-serif';

        chart.data.datasets.forEach((dataset, datasetIndex) => {
            const meta = chart.getDatasetMeta(datasetIndex);

            if (meta.hidden) {
                return;
            }

            meta.data.forEach((element, index) => {
                if (labelFilter && !labelFilter({ chart, datasetIndex, index })) {
                    return;
                }

                const raw = dataset.data[index];

                if (raw == null || raw === '') {
                    return;
                }

                const label = formatValue(raw, chart.config.options?.valueLabelFormat);
                const pos = element.tooltipPosition();
                const horizontal = chart.options.indexAxis === 'y';

                if (horizontal) {
                    ctx.textAlign = 'left';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(label, pos.x + 6, pos.y);
                    return;
                }

                ctx.textAlign = 'center';
                ctx.textBaseline = 'bottom';

                if (type === 'line') {
                    ctx.fillText(label, pos.x, Math.max(chartArea.top + 12, pos.y - 8));
                    return;
                }

                ctx.fillText(label, pos.x, Math.max(chartArea.top + 12, pos.y - 4));
            });
        });

        ctx.restore();
    },
};

Chart.register(valueLabelsPlugin);

function formatValue(value, format) {
    const num = Number(value);

    if (Number.isNaN(num)) {
        return String(value);
    }

    if (format === 'percent') {
        return `${num.toLocaleString('fr-FR', { maximumFractionDigits: 1 })} %`;
    }

    if (format === 'currency') {
        return `${num.toLocaleString('fr-FR', { maximumFractionDigits: 0 })} €`;
    }

    if (Math.abs(num) >= 1000) {
        return num.toLocaleString('fr-FR', { maximumFractionDigits: 0 });
    }

    return num.toLocaleString('fr-FR', { maximumFractionDigits: 1 });
}

function buildOptions(overrides = {}, zoom = false) {
    const fontSize = zoom ? 12 : 10;

    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: zoom ? false : undefined,
        layout: {
            padding: { left: 8, right: 12, top: 22, bottom: 8 },
        },
        plugins: {
            legend: {
                labels: {
                    boxWidth: 10,
                    boxHeight: 10,
                    usePointStyle: true,
                    font: { family: 'Plus Jakarta Sans', size: fontSize },
                    color: '#505d72',
                },
            },
            tooltip: {
                enabled: true,
            },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: {
                    color: '#667488',
                    font: { family: 'Plus Jakarta Sans', size: fontSize },
                    maxRotation: zoom ? 0 : 45,
                    autoSkip: true,
                    maxTicksLimit: zoom ? 24 : 12,
                },
                offset: true,
            },
            y: {
                grace: '8%',
                grid: { color: '#eef1f6' },
                ticks: {
                    color: '#667488',
                    font: { family: 'Plus Jakarta Sans', size: fontSize },
                    callback: (v) => formatValue(v),
                },
            },
        },
        datasets: {
            bar: {
                maxBarThickness: zoom ? 88 : 56,
                categoryPercentage: 0.72,
                barPercentage: 0.82,
            },
        },
        ...overrides,
    };
}

export default class extends Controller {
    static values = {
        config: Object,
    };

    connect() {
        this.charts = {};
        this.rendered = new Set();
        this.zoomChart = null;
        this.zoomCanvas = null;
        this.renderTab('global');
        this.element.addEventListener('vacancy-tabs:changed', (event) => {
            this.renderTab(event.detail.tab);
            this.resizeAll();
        });
        window.addEventListener('resize', this.resizeAllBound = () => this.resizeAll());
        requestAnimationFrame(() => this.resizeAll());
    }

    disconnect() {
        window.removeEventListener('resize', this.resizeAllBound);
        this.destroyZoom();
        Object.values(this.charts).forEach((chart) => chart.destroy());
    }

    getChart(key) {
        return this.charts[key] ?? null;
    }

    renderZoom(key, canvas) {
        const [tab, name] = key.split(':');
        const data = this.configValue[tab]?.[name];

        if (!data || !canvas) {
            return false;
        }

        this.destroyZoom();
        this.zoomCanvas = canvas;
        this.zoomChart = this.createChart(name, canvas, data, true);

        if (null !== this.zoomChart) {
            this.charts[`zoom:${key}`] = this.zoomChart;
            this.zoomChart.resize();
        }

        return null !== this.zoomChart;
    }

    destroyZoom() {
        if (this.zoomChart) {
            this.zoomChart.destroy();
            this.zoomChart = null;
        }

        Object.keys(this.charts).forEach((chartKey) => {
            if (chartKey.startsWith('zoom:')) {
                delete this.charts[chartKey];
            }
        });

        this.zoomCanvas = null;
    }

    getZoomImageUrl() {
        if (this.zoomChart) {
            return this.zoomChart.toBase64Image('image/png', 2);
        }

        if (this.zoomCanvas) {
            return this.zoomCanvas.toDataURL('image/png');
        }

        return null;
    }

    renderTab(tab) {
        const charts = this.configValue[tab] ?? {};

        Object.entries(charts).forEach(([name, data]) => {
            const key = `${tab}:${name}`;

            if (this.rendered.has(key)) {
                return;
            }

            const canvas = this.element.querySelector(`[data-chart="${key}"]`);

            if (!canvas) {
                return;
            }

            const chart = this.createChart(name, canvas, data, false);

            if (chart) {
                this.charts[key] = chart;
                this.rendered.add(key);
                requestAnimationFrame(() => chart.resize());
            }
        });
    }

    resizeAll() {
        Object.values(this.charts).forEach((chart) => chart.resize());
    }

    createChart(name, canvas, data, zoom = false) {
        if (!data?.labels?.length && !data?.vacancy_count?.length) {
            return null;
        }

        switch (name) {
            case 'trend':
                return this.lineTrend(canvas, data, zoom);
            case 'patrimoine_compare':
                return this.patrimoineCompare(canvas, data, zoom);
            case 'patrimoine_evolution':
                return this.patrimoineEvolution(canvas, data, zoom);
            case 'split_monthly':
            case 'monthly_split':
                return this.groupedSplit(canvas, data, zoom);
            case 'duration_buckets':
                return this.durationBuckets(canvas, data, zoom);
            case 'financial_global':
                return this.horizontalBars(canvas, data, [COLORS.orange, COLORS.brand, COLORS.cyan], zoom, 'currency');
            case 'financial_agency':
                return this.verticalBars(canvas, data, COLORS.orange, zoom, 'currency');
            case 'motifs':
            case 'motifs_pie':
                return this.doughnut(canvas, data, zoom);
            case 'typology_all':
            case 'sector':
                return this.verticalBars(canvas, data, COLORS.brand, zoom);
            case 'trend_conjonct':
            case 'trend_struct':
            case 'demolition_trend':
            case 'trend_financial':
                return this.simpleLine(canvas, data, name.includes('struct') ? COLORS.ok : COLORS.teal, zoom, name === 'trend_financial' ? 'currency' : null);
            default:
                return this.verticalBars(canvas, data, COLORS.brand, zoom);
        }
    }

    lineTrend(canvas, data, zoom) {
        return new Chart(canvas, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Lots vacants',
                        data: data.vacancy_count,
                        borderColor: COLORS.brand,
                        backgroundColor: COLORS.brandLight,
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        yAxisID: 'y',
                        pointRadius: zoom ? 4 : 3,
                    },
                    {
                        label: 'Taux vacance (%)',
                        data: data.vacancy_rate,
                        borderColor: COLORS.gold,
                        borderDash: [5, 4],
                        borderWidth: 2,
                        tension: 0.3,
                        yAxisID: 'y1',
                        pointRadius: zoom ? 4 : 3,
                    },
                ],
            },
            options: {
                ...buildOptions({}, zoom),
                valueLabelFormat: 'percent',
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: buildOptions({}, zoom).scales.x,
                    y: { ...buildOptions({}, zoom).scales.y, position: 'left', grace: '8%' },
                    y1: {
                        position: 'right',
                        grace: '8%',
                        grid: { drawOnChartArea: false },
                        ticks: {
                            color: '#667488',
                            callback: (v) => `${formatValue(v, 'percent')}`,
                        },
                    },
                },
                plugins: {
                    ...buildOptions({}, zoom).plugins,
                    valueLabels: {
                        filter: (ctx) => ctx.datasetIndex === 0,
                    },
                },
            },
        });
    }

    simpleLine(canvas, data, color, zoom, format = null) {
        return new Chart(canvas, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Evolution',
                    data: data.values,
                    borderColor: color,
                    backgroundColor: `${color}22`,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointRadius: zoom ? 4 : 3,
                }],
            },
            options: {
                ...buildOptions({}, zoom),
                valueLabelFormat: format,
            },
        });
    }

    groupedSplit(canvas, data, zoom) {
        return new Chart(canvas, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    { label: 'Conjoncturelle', data: data.conjoncturelle, backgroundColor: COLORS.teal, borderRadius: 4 },
                    { label: 'Structurelle', data: data.structurelle, backgroundColor: COLORS.orange, borderRadius: 4 },
                    { label: 'Demolition', data: data.demolition, backgroundColor: COLORS.gold, borderRadius: 4 },
                ],
            },
            options: buildOptions({
                scales: {
                    x: { ...buildOptions({}, zoom).scales.x, stacked: false },
                    y: { ...buildOptions({}, zoom).scales.y, stacked: false, beginAtZero: true },
                },
            }, zoom),
        });
    }

    patrimoineCompare(canvas, data, zoom) {
        const labelCount = data.labels?.length ?? 0;
        const tightCompare = labelCount <= 3;

        return new Chart(canvas, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    { label: 'Patrimoine total', data: data.total, backgroundColor: COLORS.brand, borderRadius: 6 },
                    { label: 'Logements occupes', data: data.occupes, backgroundColor: COLORS.orange, borderRadius: 6 },
                ],
            },
            options: buildOptions({
                plugins: {
                    ...buildOptions({}, zoom).plugins,
                    legend: { position: 'bottom' },
                },
                scales: {
                    x: {
                        ...buildOptions({}, zoom).scales.x,
                        offset: true,
                    },
                    y: {
                        ...buildOptions({}, zoom).scales.y,
                        grace: '10%',
                    },
                },
                datasets: {
                    bar: {
                        maxBarThickness: tightCompare ? (zoom ? 96 : 72) : (zoom ? 88 : 56),
                        categoryPercentage: tightCompare ? 0.45 : 0.72,
                        barPercentage: 0.9,
                    },
                },
            }, zoom),
        });
    }

    patrimoineEvolution(canvas, data, zoom) {
        return new Chart(canvas, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Logements occupes',
                        data: data.occupes,
                        borderColor: COLORS.orange,
                        backgroundColor: 'rgba(224, 123, 0, 0.08)',
                        borderWidth: 2.5,
                        fill: false,
                        tension: 0.3,
                        pointRadius: zoom ? 4 : 3,
                        yAxisID: 'y',
                    },
                    {
                        label: 'Lots vacants',
                        data: data.vacants,
                        borderColor: COLORS.teal,
                        backgroundColor: 'rgba(13, 115, 119, 0.08)',
                        borderDash: [4, 4],
                        borderWidth: 2.5,
                        fill: false,
                        tension: 0.3,
                        pointRadius: zoom ? 4 : 3,
                        yAxisID: 'y1',
                    },
                ],
            },
            options: {
                ...buildOptions({}, zoom),
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: buildOptions({}, zoom).scales.x,
                    y: {
                        ...buildOptions({}, zoom).scales.y,
                        position: 'left',
                        grace: '5%',
                        title: {
                            display: true,
                            text: 'Occupes',
                            color: COLORS.orange,
                            font: { size: zoom ? 11 : 10, weight: '600' },
                        },
                    },
                    y1: {
                        position: 'right',
                        grace: '10%',
                        beginAtZero: true,
                        grid: { drawOnChartArea: false },
                        ticks: {
                            color: COLORS.teal,
                            font: { family: 'Plus Jakarta Sans', size: zoom ? 12 : 10 },
                            callback: (v) => formatValue(v),
                        },
                        title: {
                            display: true,
                            text: 'Vacants',
                            color: COLORS.teal,
                            font: { size: zoom ? 11 : 10, weight: '600' },
                        },
                    },
                },
            },
        });
    }

    durationBuckets(canvas, data, zoom) {
        const colors = [COLORS.orange, COLORS.ok, COLORS.gold, COLORS.brand];

        return new Chart(canvas, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Lots',
                    data: data.values,
                    backgroundColor: colors.slice(0, data.labels.length),
                    borderRadius: 6,
                }],
            },
            options: buildOptions({
                plugins: { legend: { display: false } },
                scales: {
                    x: buildOptions({}, zoom).scales.x,
                    y: { ...buildOptions({}, zoom).scales.y, beginAtZero: true },
                },
            }, zoom),
        });
    }

    doughnut(canvas, data, zoom) {
        return new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: data.labels,
                datasets: [{
                    data: data.values,
                    backgroundColor: palette.slice(0, data.labels.length),
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: zoom ? false : undefined,
                layout: { padding: 12 },
                cutout: '58%',
                plugins: {
                    legend: { position: 'bottom', labels: { font: { size: zoom ? 12 : 10 } } },
                    valueLabels: false,
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.label}: ${formatValue(ctx.raw)}`,
                        },
                    },
                },
            },
        });
    }

    verticalBars(canvas, data, color, zoom, format = null) {
        return new Chart(canvas, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: '',
                    data: data.values,
                    backgroundColor: color,
                    borderRadius: 5,
                }],
            },
            options: buildOptions({
                valueLabelFormat: format,
                plugins: { legend: { display: false } },
                scales: {
                    x: buildOptions({}, zoom).scales.x,
                    y: { ...buildOptions({}, zoom).scales.y, beginAtZero: true },
                },
            }, zoom),
        });
    }

    horizontalBars(canvas, data, colors, zoom, format = null) {
        return new Chart(canvas, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Montant',
                    data: data.values,
                    backgroundColor: colors.slice(0, data.labels.length),
                    borderRadius: 5,
                }],
            },
            options: buildOptions({
                valueLabelFormat: format,
                indexAxis: 'y',
                plugins: { legend: { display: false } },
                scales: {
                    x: { ...buildOptions({}, zoom).scales.y, beginAtZero: true },
                    y: { ...buildOptions({}, zoom).scales.x, grid: { display: false } },
                },
            }, zoom),
        });
    }
}
