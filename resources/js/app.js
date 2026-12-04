

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;

Alpine.start();

document.querySelectorAll('[data-game-chart]').forEach((canvas) => {
    const pixelTheme = canvas.hasAttribute('data-pixel-theme');
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: JSON.parse(canvas.dataset.labels),
            datasets: [{
                label: canvas.dataset.datasetLabel,
                data: JSON.parse(canvas.dataset.values),
                backgroundColor: pixelTheme ? '#2ecc71' : '#4f46e5',
            }],
        },
        options: {
            responsive: true,
            plugins: { legend: { labels: { color: pixelTheme ? '#b8ffd0' : '#666' } } },
            scales: {
                x: { ticks: { color: pixelTheme ? '#b8ffd0' : '#666' }, grid: { color: pixelTheme ? '#26352b' : 'rgba(0, 0, 0, 0.1)' } },
                y: { beginAtZero: true, ticks: { precision: 0, color: pixelTheme ? '#b8ffd0' : '#666' }, grid: { color: pixelTheme ? '#26352b' : 'rgba(0, 0, 0, 0.1)' } },
            },
        },
    });
});
