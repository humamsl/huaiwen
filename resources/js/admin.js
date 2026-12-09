import './app';
import {
    Chart, ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Legend,
    LinearScale, LineController, LineElement, PointElement, Tooltip, Filler,
} from 'chart.js';

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Legend,
    LinearScale, LineController, LineElement, PointElement, Tooltip, Filler);

Chart.defaults.font.family = "'Inter', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.color = '#5b6474';
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.boxWidth = 8;

const palette = ['#2f6bff', '#0e2446', '#5a8dff', '#8fb4ff', '#15325f', '#bdd3ff'];

function render(el) {
    const config = JSON.parse(el.dataset.chart);
    const type = config.type;
    const datasetColors = config.colors ?? palette;

    const dataset = {
        label: config.label ?? '',
        data: config.data,
        backgroundColor: type === 'line' ? 'rgba(47,107,255,0.12)' : datasetColors,
        borderColor: type === 'line' ? '#2f6bff' : (type === 'doughnut' ? '#ffffff' : datasetColors),
        borderWidth: type === 'doughnut' ? 3 : (type === 'line' ? 2.5 : 0),
        borderRadius: type === 'bar' ? 8 : 0,
        maxBarThickness: 36,
        fill: type === 'line',
        tension: 0.35,
        pointRadius: type === 'line' ? 3 : 0,
        pointBackgroundColor: '#2f6bff',
    };

    new Chart(el, {
        type,
        data: { labels: config.labels, datasets: [dataset] },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: type === 'doughnut' ? '68%' : undefined,
            indexAxis: config.horizontal ? 'y' : 'x',
            plugins: {
                legend: { display: type === 'doughnut', position: 'bottom' },
                tooltip: {
                    callbacks: config.tooltips ? { title: (items) => config.tooltips[items[0].dataIndex] } : {},
                },
            },
            scales: type === 'doughnut' ? {} : {
                x: { grid: { display: config.horizontal ?? false, color: '#eef1f5' }, ticks: { precision: 0 } },
                y: { grid: { display: !config.horizontal, color: '#eef1f5' }, beginAtZero: true, ticks: { precision: 0 } },
            },
        },
    });
}

document.querySelectorAll('canvas[data-chart]').forEach(render);
