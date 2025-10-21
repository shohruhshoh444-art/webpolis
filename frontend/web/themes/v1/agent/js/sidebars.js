(() => {
    'use strict'
    const tooltipTriggerList = Array.from(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    tooltipTriggerList.forEach(tooltipTriggerEl => {
        new bootstrap.Tooltip(tooltipTriggerEl)
    })

    // document.addEventListener('DOMContentLoaded', function () {
    //     // Dashboard elementlarini tekshirish
    //     const doughnutElement = document.getElementById('doughnutChart');
    //     const stackedBarElement = document.getElementById('stackedBarChart');
    //     const lineElement = document.getElementById('lineChart');
    //
    //     // Agar dashboard sahifasida bo'lsak
    //     if (doughnutElement && stackedBarElement && lineElement) {
    //         const ctxDoughnut = doughnutElement.getContext('2d');
    //         const ctxStackedBar = stackedBarElement.getContext('2d');
    //         const ctxLine = lineElement.getContext('2d');
    //
    //         // jQuery elementlarni tekshirish
    //         const pieLabel = $('#chart_pie_label');
    //         const barLabel = $('#chart_bar_label');
    //
    //         if (pieLabel.length === 0 || barLabel.length === 0) {
    //             console.warn('Dashboard ma\'lumotlari topilmadi');
    //             return;
    //         }
    //
    //         var pie_label = pieLabel.val();
    //         var bar_label = barLabel.val();
    //         var pie_label_text = $('#chart_pie_label_text').val();
    //         var pie_type_label = $('#chart_pie_type_label').val();
    //
    //         // JSON parse qilishdan oldin tekshirish
    //         try {
    //             pie_type_label = JSON.parse(pie_type_label || '[]');
    //             var pie_type_value = JSON.parse($('#chart_pie_type_value').val() || '[]');
    //             var bar_type_label = JSON.parse($('#chart_bar_type_label').val() || '[]');
    //             var bar_type_value = JSON.parse($('#chart_bar_type_value').val() || '[]');
    //         } catch (e) {
    //             console.error('JSON parse xatosi:', e);
    //             return;
    //         }
    //
    //         // Doughnut Chart
    //         const doughnutChart = new Chart(ctxDoughnut, {
    //             type: 'doughnut',
    //             data: {
    //                 labels: pie_type_label,
    //                 datasets: [{
    //                     label: pie_label_text,
    //                     data: pie_type_value,
    //                     backgroundColor: [
    //                         'rgba(54,162,235, 0.8)',
    //                         'rgba(254,99,131, 0.8)',
    //                         'rgba(255,204,86, 0.8)',
    //                         'rgba(74,192,192, 0.8)'
    //                     ],
    //                     borderColor: [
    //                         'rgba(54,162,235, 1)',
    //                         'rgba(254,99,131, 1)',
    //                         'rgba(255,204,86, 1)',
    //                         'rgba(74,192,192, 1)'
    //                     ],
    //                     borderWidth: 2
    //                 }]
    //             },
    //             options: {
    //                 responsive: true,
    //                 plugins: {
    //                     legend: { position: 'top' },
    //                     title: { display: true, text: pie_label }
    //                 }
    //             }
    //         });
    //
    //         // Stacked Bar Chart
    //         const stackedBarChart = new Chart(ctxStackedBar, {
    //             type: 'bar',
    //             data: {
    //                 labels: bar_type_label,
    //                 datasets: bar_type_value
    //             },
    //             options: {
    //                 responsive: true,
    //                 plugins: {
    //                     legend: { position: 'top' },
    //                     title: { display: true, text: bar_label }
    //                 },
    //                 scales: {
    //                     x: { stacked: true },
    //                     y: { stacked: true }
    //                 }
    //             }
    //         });
    //
    //         // Line Chart
    //         const lineChart = new Chart(ctxLine, {
    //             type: 'line',
    //             data: {
    //                 labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
    //                 datasets: [{
    //                     label: 'Weekly Sales',
    //                     data: [1000, 1500, 800, 1200],
    //                     backgroundColor: 'rgba(255,204,86, 0.8)',
    //                     borderColor: 'rgba(255,204,86, 1)',
    //                     borderWidth: 2
    //                 }]
    //             },
    //             options: {
    //                 responsive: true,
    //                 plugins: {
    //                     legend: { position: 'top' },
    //                     title: { display: true, text: 'Weekly Sales' }
    //                 }
    //             }
    //         });
    //     } else {
    //         console.log('Dashboard canvas elementlari topilmadi - bu normal (report sahifasida)');
    //     }
    // });
})()


