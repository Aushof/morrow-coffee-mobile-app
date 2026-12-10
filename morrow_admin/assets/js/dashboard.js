
// ===================================
// MORROW COFFEE - DASHBOARD CHARTS
// ===================================


// GRAFIK PENDAPATAN 7 HARI TERAKHIR

const revenueCanvas = document.getElementById('revenueChart');

if (revenueCanvas) {
    const labels = JSON.parse(
        revenueCanvas.dataset.labels || '[]'
    );

    const revenueData = JSON.parse(
        revenueCanvas.dataset.values || '[]'
    );

    new Chart(revenueCanvas, {
        type: 'line',

        data: {
            labels: labels,

            datasets: [{
                label: 'Pendapatan',
                data: revenueData,

                borderColor: '#87502e',
                backgroundColor: 'rgba(135,80,46,0.15)',
                fill: true,
                tension: 0.35,
                borderWidth: 3,
                pointRadius: 5,
                pointBackgroundColor: '#87502e'
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    display: false
                }
            },

            scales: {
    y: {
        beginAtZero: true,

        max: revenueData.every(value => Number(value) === 0)
            ? 1000000
            : undefined,

        ticks: {
            callback: function(value) {
                if (value >= 1000000) {
                    return (value / 1000000).toFixed(1) + ' Jt';
                }

                if (value >= 1000) {
                    return (value / 1000).toFixed(0) + ' Rb';
                }

                return value.toLocaleString('id-ID');
            }
        }
    }
}
        }
    });
}


// ===================================
// DIAGRAM STATUS PESANAN
// ===================================

const orderCanvas = document.getElementById('orderChart');

if (orderCanvas) {
    const orderData = JSON.parse(
        orderCanvas.dataset.values || '[0,0,0]'
    );

    new Chart(orderCanvas, {
        type: 'doughnut',

       data: {
    labels: [
        'Menunggu Konfirmasi',
        'Diproses',
        'Selesai',
        'Dibatalkan'
    ],

    datasets: [{
        data: orderData,

        backgroundColor: [
            '#d6a15d',
            '#f2a000',
            '#684126',
            '#ef5147'
        ],

        borderWidth: 0,
        hoverOffset: 5
    }]
},

        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',

            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
}
