/*
 Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
 GPLv2 or later, see license.txt
 */

// Charts of [mcl-stats] with Chart.js (js/vendor/chart.umd.min.js), the data comes from MclStatistics (mclStatistics)
(() => {
    // Colors of Google Charts, which the plugin used before
    const COLORS = ['#3366cc', '#dc3912', '#ff9900', '#109618', '#990099', '#0099c6', '#dd4477', '#66aa00',
        '#b82e2e', '#316395', '#994499', '#22aa99', '#aaaa11', '#6633cc', '#e67300', '#8b0707', '#651067',
        '#329262', '#5574a6', '#3b3eac', '#b77322', '#16d620', '#b91383', '#f4359e', '#9c5935', '#a9c413',
        '#2a778d', '#668d1c', '#bea413', '#0c5922', '#743411'];

    // After the 31 colors: hues with the golden angle, so neighbouring colors differ clearly
    const color = (index) => {
        if (index < COLORS.length) {
            return COLORS[index];
        }

        const n = index - COLORS.length;

        return `hsl(${Math.round(n * 137.508 % 360)}, ${n % 2 ? 55 : 70}%, ${n % 3 === 1 ? 35 : 50}%)`;
    };

    const numberFormat = new Intl.NumberFormat(document.documentElement.lang || undefined);
    const totalFooter = (total) => `${mclStatistics.total}: ${numberFormat.format(total)}`;

    // No height limit, all categories are shown (mclPlotHeight makes the chart higher)
    const legend = {position: 'top', maxHeight: 10000, labels: {boxWidth: 12, boxHeight: 12}};

    // Canvas in the div of the page, the height of the div is the height of the chart
    const createCanvas = (id, height) => {
        const container = document.getElementById(id);

        if (!container) {
            return null;
        }

        container.style.position = 'relative';
        container.style.height = `${height}px`;

        return container.appendChild(document.createElement('canvas'));
    };

    // The plot area keeps its height (options.plugins.mclPlotHeight), the legend gets the space it needs
    const fitHeight = {
        id: 'mclPlotHeight',
        afterLayout(chart, args, options) {
            const missing = options.height - (chart.chartArea.bottom - chart.chartArea.top);

            if (Math.abs(missing) > 1) {
                chart.canvas.parentNode.style.height = `${chart.canvas.parentNode.offsetHeight + missing}px`;
            }
        }
    };

    // Sum of the visible categories at the end of every bar
    const totalLabels = {
        id: 'mclTotalLabels',
        afterDatasetsDraw(chart) {
            const ctx = chart.ctx;

            ctx.save();
            ctx.font = 'bold 9px Arial, sans-serif';
            ctx.fillStyle = '#000';
            ctx.textBaseline = 'middle';

            chart.data.labels.forEach((label, i) => {
                const total = chart.data.datasets.reduce((sum, dataset, d) => chart.isDatasetVisible(d) ? sum + dataset.data[i] : sum, 0);

                ctx.fillText(numberFormat.format(total), chart.scales.x.getPixelForValue(total) + 3, chart.scales.y.getPixelForValue(i));
            });

            ctx.restore();
        }
    };

    // One dataset per category: {labels: [...], values: [[category 1], [category 2], ...]}
    const datasets = (data, options = {}) => mclStatistics.categories.map((name, c) => ({
            label: name,
            data: data.values[c],
            backgroundColor: color(c),
            ...options
        }));

    const drawBarChart = (data, id) => {
        const plotHeight = data.labels.length * 15;
        const canvas = createCanvas(id, plotHeight + 100);

        if (!canvas) {
            return;
        }

        new Chart(canvas, {
            type: 'bar',
            plugins: [totalLabels, fitHeight],
            data: {labels: data.labels.map(String), datasets: datasets(data)},
            options: {
                indexAxis: 'y',
                maintainAspectRatio: false,
                animation: false,
                layout: {padding: {right: 45}},
                datasets: {bar: {categoryPercentage: 0.7, barPercentage: 1}},
                interaction: {mode: 'index', axis: 'y', intersect: false},
                plugins: {
                    legend,
                    mclPlotHeight: {height: plotHeight},
                    tooltip: {callbacks: {footer: (items) => totalFooter(items.reduce((sum, item) => sum + item.parsed.x, 0))}}
                },
                scales: {
                    x: {stacked: true, beginAtZero: true},
                    y: {stacked: true, grid: {display: false}, ticks: {autoSkip: false}}
                }
            }
        });
    };

    // Stacked areas, data.totals is the average of all categories
    const drawAverageChart = (data) => {
        const canvas = createCanvas('average_consumption_development_chart_div', 400);

        if (!canvas || data.labels.length === 0) {
            return;
        }

        const y = {stacked: true, beginAtZero: true};

        // Limit the y-axis to the last total + max delta, the first days fluctuate a lot
        if (mclStatistics.maxDelta > 0) {
            y.max = Math.ceil(data.totals[data.totals.length - 1] + mclStatistics.maxDelta);
        }

        new Chart(canvas, {
            type: 'line',
            plugins: [fitHeight],
            data: {
                labels: data.labels,
                datasets: datasets(data, {fill: true, borderWidth: 0.5, pointRadius: 0}).map((dataset) => ({...dataset, borderColor: dataset.backgroundColor}))
            },
            options: {
                maintainAspectRatio: false,
                animation: false,
                interaction: {mode: 'index', intersect: false},
                plugins: {
                    legend,
                    mclPlotHeight: {height: 260},
                    tooltip: {callbacks: {footer: (items) => totalFooter(data.totals[items[0].dataIndex])}}
                },
                scales: {
                    x: {ticks: {maxRotation: 45, minRotation: 45, autoSkipPadding: 10}, grid: {display: false}},
                    y
                }
            }
        });
    };

    const draw = () => {
        Chart.defaults.font.family = 'Arial, sans-serif';
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#222';

        ['daily', 'hourly', 'monthly', 'yearly'].forEach((chart) => drawBarChart(mclStatistics.charts[chart], `${chart}_chart_div`));
        drawAverageChart(mclStatistics.charts.average);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', draw);
    } else {
        draw();
    }
})();
