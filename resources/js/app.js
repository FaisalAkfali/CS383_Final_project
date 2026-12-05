

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;

Alpine.start();

document.querySelectorAll('[data-game-chart]').forEach((canvas) => {
    const pixelTheme = canvas.hasAttribute('data-pixel-theme');
    const font = { family: getComputedStyle(canvas).fontFamily };
    const chart = new Chart(canvas, {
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
            font,
            plugins: {
                legend: { labels: { font, color: pixelTheme ? '#b8ffd0' : '#666' } },
                tooltip: { titleFont: font, bodyFont: font, footerFont: font },
            },
            scales: {
                x: { ticks: { font, color: pixelTheme ? '#b8ffd0' : '#666' }, grid: { color: pixelTheme ? '#26352b' : 'rgba(0, 0, 0, 0.1)' } },
                y: { beginAtZero: true, ticks: { font, precision: 0, color: pixelTheme ? '#b8ffd0' : '#666' }, grid: { color: pixelTheme ? '#26352b' : 'rgba(0, 0, 0, 0.1)' } },
            },
        },
    });
    document.fonts.ready.then(() => chart.update());
});
