import { Chart, BarController, BarElement, CategoryScale, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

document.querySelectorAll('[data-co2-chart]').forEach((el) => {
    const rows = JSON.parse(el.dataset.co2Chart);
    new Chart(el, {
        type: 'bar',
        data: {
            labels: rows.map((r) => r.label),
            datasets: [{ data: rows.map((r) => r.co2_kg), backgroundColor: '#10b981', hoverBackgroundColor: '#047857', borderRadius: 6, maxBarThickness: 28 }],
        },
        options: {
            maintainAspectRatio: false,
            plugins: { tooltip: { callbacks: { label: (c) => `${c.parsed.y} kg CO₂` } } },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#64748b', font: { family: 'Plus Jakarta Sans' } } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: '#f1f5f9' }, ticks: { color: '#64748b', font: { family: 'Plus Jakarta Sans' } } },
            },
        },
    });
});
