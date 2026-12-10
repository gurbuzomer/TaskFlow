import Chart from 'chart.js/auto';
import './reorder';

window.renderWorkCharts = function (payload) {
    window.__workCharts = window.__workCharts || [];
    window.__workCharts.forEach((chart) => chart.destroy());
    window.__workCharts = [];

    const dark = document.documentElement.classList.contains('dark');
    const text = dark ? '#d4d4d4' : '#3f3f46';
    const grid = dark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
    const palette = ['#0f766e', '#b45309', '#1d4ed8', '#be123c', '#4d7c0f', '#6d28d9', '#0369a1', '#a16207'];

    const scales = {
        x: { ticks: { color: text }, grid: { color: grid } },
        y: { ticks: { color: text, precision: 0 }, grid: { color: grid }, beginAtZero: true },
    };

    const mount = (id, config) => {
        const canvas = document.getElementById(id);

        if (! canvas) {
            return;
        }

        window.__workCharts.push(new Chart(canvas, config));
    };

    mount('chart-trend', {
        type: 'bar',
        data: {
            labels: payload.trend.labels,
            datasets: [
                { label: 'Opened', data: payload.trend.opened, backgroundColor: '#2563EB' },
                { label: 'Completed', data: payload.trend.completed, backgroundColor: '#16A34A' },
                { label: 'Reports', data: payload.trend.reports, backgroundColor: '#64748B' },
            ],
        },
        options: { responsive: true, plugins: { legend: { labels: { color: text } } }, scales },
    });

    mount('chart-status', {
        type: 'doughnut',
        data: {
            labels: payload.statuses.labels,
            datasets: [{ data: payload.statuses.values, backgroundColor: payload.statuses.colors.length ? payload.statuses.colors : palette }],
        },
        options: { plugins: { legend: { labels: { color: text } } } },
    });

    mount('chart-flow', {
        type: 'bar',
        data: {
            labels: payload.flow.labels,
            datasets: [{ label: 'Status changes', data: payload.flow.values, backgroundColor: payload.flow.colors.length ? payload.flow.colors : palette }],
        },
        options: { responsive: true, plugins: { legend: { labels: { color: text } } }, scales },
    });
};
