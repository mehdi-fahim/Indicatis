import { Controller } from '@hotwired/stimulus';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

const COLORS = {
    indigo: '#667EEA',
    indigoLight: 'rgba(102, 126, 234, 0.18)',
    indigoSoft: '#A5B4FC',
    coral: '#FF8A80',
    coralLight: 'rgba(255, 138, 128, 0.15)',
    lavender: '#EEF1F8',
    brand: '#667EEA',
    brandLight: 'rgba(102, 126, 234, 0.18)',
    ok: '#22C55E',
    amber: '#F59E0B',
    gold: '#FFAB91',
    slate: '#9BA4B7',
    stone: '#C5CCDB',
    alert: '#EF4444',
    accent: '#FF8A80',
    ink400: '#9BA4B7',
    orange: '#FF8A80',
    teal: '#818CF8',
    cyan: '#A5B4FC',
    warn: '#F59E0B',
    purple: '#764BA2',
};

const palette = [COLORS.indigo, COLORS.coral, COLORS.indigoSoft, COLORS.amber, COLORS.ok, COLORS.slate, COLORS.teal, COLORS.stone];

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
        ctx.fillStyle = '#52586f';
        ctx.font = '600 10px "Inter", sans-serif';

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
        layout: { padding: { left: 8, right: 12, top: 22, bottom: 8 } },
        plugins: {
            legend: {
                labels: {
                    boxWidth: 10,
                    boxHeight: 10,
                    usePointStyle: true,
                    font: { family: 'Inter', size: fontSize },
                    color: '#4a5568',
                },
            },
            tooltip: {
                enabled: true,
                backgroundColor: '#1c2330',
                titleFont: { family: 'Inter', size: fontSize, weight: '600' },
                bodyFont: { family: 'Inter', size: fontSize },
                padding: 10,
                cornerRadius: 6,
            },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: {
                    color: '#5f6b7c',
                    font: { family: 'Inter', size: fontSize },
                    maxRotation: zoom ? 0 : 45,
                    autoSkip: true,
                    maxTicksLimit: zoom ? 24 : 12,
                },
                offset: true,
            },
            y: {
                grace: '8%',
                grid: { color: '#e8eaf4' },
                ticks: {
                    color: '#6b7289',
                    font: { family: 'Inter', size: fontSize },
                    callback: (v) => formatValue(v),
                },
            },
        },
        datasets: {
            bar: {
                maxBarThickness: zoom ? 80 : 52,
                categoryPercentage: 0.72,
                barPercentage: 0.82,
                borderRadius: 4,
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
        this.onTabChanged = (event) => {
            this.renderTab(event.detail.tab);
            this.resizeAll();
        };
        this.element.addEventListener('vacancy-tabs:changed', this.onTabChanged);
        this.element.addEventListener('impayes-tabs:changed', this.onTabChanged);
        window.addEventListener('resize', this.resizeAllBound = () => this.resizeAll());
        requestAnimationFrame(() => this.resizeAll());
    }

    disconnect() {
        window.removeEventListener('resize', this.resizeAllBound);
        if (this.onTabChanged) {
            this.element.removeEventListener('vacancy-tabs:changed', this.onTabChanged);
            this.element.removeEventListener('impayes-tabs:changed', this.onTabChanged);
        }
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
        if (!data?.labels?.length && !data?.values?.length && !data?.vacancy_count?.length && !data?.montants?.length) {
            return null;
        }

        switch (name) {
            case 'trend':
                return this.lineTrend(canvas, data, zoom);
            case 'trend_montant':
                return this.simpleLine(canvas, data, COLORS.coral, zoom, 'currency');
            case 'trend_pla':
                return this.simpleLine(canvas, data, COLORS.brand, zoom);
            case 'impayes_evolution':
                return this.impayesEvolution(canvas, data, zoom);
            case 'groupe_pie':
                return this.doughnut(canvas, data, zoom);
            case 'agency_montant':
                return this.verticalBars(canvas, data, COLORS.brand, zoom, 'currency');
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

    impayesEvolution(canvas, data, zoom) {
        return new Chart(canvas, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Encours (€)',
                        data: data.montants,
                        borderColor: COLORS.coral,
                        backgroundColor: COLORS.coralLight,
                        borderWidth: 2.5,
                        fill: false,
                        tension: 0.35,
                        pointRadius: zoom ? 4 : 3,
                        yAxisID: 'y',
                    },
                    {
                        label: 'Comptes PLA',
                        data: data.plas,
                        borderColor: COLORS.brand,
                        borderDash: [4, 4],
                        borderWidth: 2.5,
                        fill: false,
                        tension: 0.35,
                        pointRadius: zoom ? 4 : 3,
                        yAxisID: 'y1',
                    },
                ],
            },
            options: {
                ...buildOptions({}, zoom),
                valueLabelFormat: 'currency',
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: buildOptions({}, zoom).scales.x,
                    y: {
                        ...buildOptions({}, zoom).scales.y,
                        position: 'left',
                        grace: '5%',
                        ticks: { callback: (v) => formatValue(v, 'currency') },
                        title: {
                            display: true,
                            text: 'Encours €',
                            color: COLORS.coral,
                            font: { size: zoom ? 11 : 10, weight: '600' },
                        },
                    },
                    y1: {
                        position: 'right',
                        grace: '10%',
                        beginAtZero: true,
                        grid: { drawOnChartArea: false },
                        ticks: { color: COLORS.brand },
                        title: {
                            display: true,
                            text: 'Comptes PLA',
                            color: COLORS.brand,
                            font: { size: zoom ? 11 : 10, weight: '600' },
                        },
                    },
                },
                plugins: {
                    ...buildOptions({}, zoom).plugins,
                    valueLabels: { filter: (ctx) => ctx.datasetIndex === 0 },
                },
            },
        });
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
                    { label: 'Conjoncturelle', data: data.conjoncturelle, backgroundColor: COLORS.indigo, borderRadius: 6 },
                    { label: 'Structurelle', data: data.structurelle, backgroundColor: COLORS.indigoSoft, borderRadius: 6 },
                    { label: 'Demolition', data: data.demolition, backgroundColor: COLORS.coral, borderRadius: 6 },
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
                    { label: 'Patrimoine total', data: data.total, backgroundColor: COLORS.indigo, borderRadius: 6 },
                    { label: 'Logements occupes', data: data.occupes, backgroundColor: COLORS.coral, borderRadius: 6 },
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
                            font: { family: 'Inter', size: zoom ? 12 : 10 },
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
        const colors = [COLORS.coral, COLORS.indigo, COLORS.amber, COLORS.indigoSoft, COLORS.ok];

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
