document.addEventListener('DOMContentLoaded', () => {
    const chartCanvas = document.getElementById('chart-penilaian');

    if (!chartCanvas || typeof Chart === 'undefined') {
        return;
    }

    const labels = JSON.parse(chartCanvas.dataset.labels || '[]');
    const values = JSON.parse(chartCanvas.dataset.values || '[]');

    if (!labels.length || !values.length) {
        chartCanvas.insertAdjacentHTML('afterend', '<p class="text-muted small mt-3">Belum ada data penilaian yang dapat ditampilkan.</p>');
        return;
    }

    new Chart(chartCanvas, {
        type: 'doughnut',
        data: {
            labels,
            datasets: [{
                data: values,
                backgroundColor: [
                    '#4c6ef5',
                    '#845ef7',
                    '#f783ac',
                    '#f59f00',
                    '#12b886',
                    '#15aabf'
                ],
                borderWidth: 0,
                hoverOffset: 10
            }]
        },
        options: {
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                }
            }
        }
    });
});

