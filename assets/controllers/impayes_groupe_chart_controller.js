import { Controller } from '@hotwired/stimulus';
import { Chart } from 'chart.js';

const COLORS = {
    coral: '#FF8A80',
    coralLight: 'rgba(255, 138, 128, 0.15)',
    brand: '#667EEA',
};

function formatValue(value, format) {
    const num = Number(value);

    if (Number.isNaN(num)) {
        return String(value);
    }

    if (format === 'currency') {
        return `${num.toLocaleString('fr-FR', { maximumFractionDigits: 0 })} €`;
    }

    return num.toLocaleString('fr-FR', { maximumFractionDigits: 0 });
}

function formatOptionLabel(group) {
    const montant = formatValue(group.current_montant, 'currency');
    const pla = formatValue(group.current_pla);

    return `${group.label} — ${montant} (${pla} PLA)`;
}

export default class extends Controller {
    static targets = ['select', 'canvas'];

    static values = {
        config: Object,
        title: String,
    };

    connect() {
        this.chart = null;
        this.zoomChart = null;
        this.populateSelect();
        this.render(this.configValue.default);
        this.onTabChanged = () => {
            if (!this.element.closest('[hidden]') && this.chart) {
                requestAnimationFrame(() => this.chart.resize());
            }
        };
        this.element.closest('[data-controller~="impayes-tabs"]')?.addEventListener('impayes-tabs:changed', this.onTabChanged);
    }

    disconnect() {
        this.element.closest('[data-controller~="impayes-tabs"]')?.removeEventListener('impayes-tabs:changed', this.onTabChanged);
        this.destroyChart();
        this.destroyZoomChart();
    }

    change() {
        this.render(this.selectTarget.value);
    }

    render(label) {
        const group = this.configValue.groups?.find((entry) => entry.label === label);

        if (!group || !this.hasCanvasTarget) {
            return;
        }

        this.destroyChart();

        const data = {
            labels: this.configValue.labels ?? [],
            montants: group.montants ?? [],
            plas: group.plas ?? [],
        };

        this.chart = this.createEvolutionChart(this.canvasTarget, data, false);
    }

    renderZoom(canvas) {
        const group = this.configValue.groups?.find((entry) => entry.label === this.selectTarget.value);

        if (!group || !canvas) {
            return false;
        }

        this.destroyZoomChart();

        const data = {
            labels: this.configValue.labels ?? [],
            montants: group.montants ?? [],
            plas: group.plas ?? [],
        };

        this.zoomChart = this.createEvolutionChart(canvas, data, true);

        if (this.zoomChart) {
            this.zoomChart.resize();
        }

        return null !== this.zoomChart;
    }

    getZoomImageUrl() {
        return this.zoomChart?.toBase64Image('image/png', 2) ?? null;
    }

    destroyZoomChart() {
        if (this.zoomChart) {
            this.zoomChart.destroy();
            this.zoomChart = null;
        }
    }

    destroyChart() {
        if (this.chart) {
            this.chart.destroy();
            this.chart = null;
        }
    }

    populateSelect() {
        const groups = this.configValue.groups ?? [];

        this.selectTarget.replaceChildren();

        groups.forEach((group) => {
            const option = document.createElement('option');
            option.value = group.label;
            option.textContent = formatOptionLabel(group);
            this.selectTarget.append(option);
        });

        if (this.configValue.default) {
            this.selectTarget.value = this.configValue.default;
        }
    }

    createEvolutionChart(canvas, data, zoom) {
        if (!data.labels?.length) {
            return null;
        }

        const fontSize = zoom ? 12 : 10;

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
                responsive: true,
                maintainAspectRatio: false,
                animation: zoom ? false : undefined,
                layout: { padding: { left: 8, right: 12, top: 22, bottom: 8 } },
                interaction: { mode: 'index', intersect: false },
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
                        position: 'left',
                        grace: '5%',
                        grid: { color: '#e8eaf4' },
                        ticks: {
                            color: '#6b7289',
                            font: { family: 'Inter', size: fontSize },
                            callback: (v) => formatValue(v, 'currency'),
                        },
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
                        ticks: { color: COLORS.brand, font: { family: 'Inter', size: fontSize } },
                        title: {
                            display: true,
                            text: 'Comptes PLA',
                            color: COLORS.brand,
                            font: { size: zoom ? 11 : 10, weight: '600' },
                        },
                    },
                },
            },
        });
    }
}
