import './bootstrap';
import Chart from 'chart.js/auto';

// grafik task per kategori di dashboard
const canvas = document.getElementById('categoryChart');

if (canvas) {
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: JSON.parse(canvas.dataset.labels),
            datasets: [{
                label: 'Tasks',
                data: JSON.parse(canvas.dataset.values),
                backgroundColor: '#16a34a',
            }],
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
}
