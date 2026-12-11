/*
 Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
 
 This program is free software; you can redistribute it and/or modify
 it under the terms of the GNU General Public License as published by
 the Free Software Foundation; either version 2 of the License, or
 (at your option) any later version.
 
 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 GNU General Public License for more details.
 
 You should have received a copy of the GNU General Public License along
 with this program; if not, write to the Free Software Foundation, Inc.,
 51 Franklin Street, Fifth Floor, Boston, MA 02110-1301 USA.
 */

// Statistic charts with Chart.js (js/vendor/chart.umd.min.js), the data comes from MclStatistics (js_params)
(function () {
// Colors of Google Charts, which the plugin used before
    var COLORS = ['#3366cc', '#dc3912', '#ff9900', '#109618', '#990099', '#0099c6', '#dd4477', '#66aa00',
        '#b82e2e', '#316395', '#994499', '#22aa99', '#aaaa11', '#6633cc', '#e67300', '#8b0707', '#651067',
        '#329262', '#5574a6', '#3b3eac', '#b77322', '#16d620', '#b91383', '#f4359e', '#9c5935', '#a9c413',
        '#2a778d', '#668d1c', '#bea413', '#0c5922', '#743411'];
    // After the 31 colors: hues with the golden angle, so neighbouring colors differ clearly
    function color(index) {
        if (index < COLORS.length) {
            return COLORS[index];
        }

        var n = index - COLORS.length;
        return 'hsl(' + Math.round(n * 137.508 % 360) + ', ' + (n % 2 ? 55 : 70) + '%, ' + (n % 3 === 1 ? 35 : 50) + '%)';
    }
    var numberFormat = new Intl.NumberFormat(document.documentElement.lang || undefined);
    Chart.defaults.font.family = 'Arial, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#222';
    // No height limit, all categories are shown (mclPlotHeight makes the chart higher)
    var legend = {
        position: 'top',
        maxHeight: 10000,
        labels: {boxWidth: 12, boxHeight: 12}
    };
    // Canvas in the div of the page, the height of the div is the height of the chart
    function createCanvas(id, height) {
        var container = document.getElementById(id);
        if (!container) {
            return null;
        }

        container.style.position = 'relative';
        container.style.height = height + 'px';
        var canvas = document.createElement('canvas');
        container.appendChild(canvas);
        return canvas;
    }

    // The plot area keeps its height (options.plugins.mclPlotHeight), the legend gets the space it needs
    var fitHeight = {
        id: 'mclPlotHeight',
        afterLayout: function (chart, args, options) {
            var missing = options.height - (chart.chartArea.bottom - chart.chartArea.top);
            if (Math.abs(missing) > 1) {
                chart.canvas.parentNode.style.height = (chart.canvas.parentNode.offsetHeight + missing) + 'px';
            }
        }
    };
    // Sum of the visible categories at the end of every bar
    var totalLabels = {
        id: 'mclTotalLabels',
        afterDatasetsDraw: function (chart) {
            var ctx = chart.ctx;
            ctx.save();
            ctx.font = 'bold 9px Arial, sans-serif';
            ctx.fillStyle = '#000';
            ctx.textBaseline = 'middle';
            chart.data.labels.forEach(function (label, i) {
                var total = 0;
                chart.data.datasets.forEach(function (dataset, d) {
                    if (chart.isDatasetVisible(d)) {
                        total += dataset.data[i];
                    }
                });
                ctx.fillText(numberFormat.format(total), chart.scales.x.getPixelForValue(total) + 3, chart.scales.y.getPixelForValue(i));
            });
            ctx.restore();
        }
    };
    // Rows: ["Date", categories..., "ROLE_ANNOTATION", "Total"], then [label, values..., total, total]
    function drawBarChart(json, id) {
        var rows = JSON.parse(json);
        var header = rows.shift();
        var plotHeight = rows.length * 15;
        var canvas = createCanvas(id, plotHeight + 100);
        if (!canvas) {
            return;
        }

        new Chart(canvas, {
            type: 'bar',
            plugins: [totalLabels, fitHeight],
            data: {
                labels: rows.map(function (row) {
                    return String(row[0]);
                }),
                datasets: header.slice(1, -2).map(function (name, c) {
                    return {
                        label: name,
                        data: rows.map(function (row) {
                            return Number(row[c + 1]);
                        }),
                        backgroundColor: color(c)
                    };
                })
            },
            options: {
                indexAxis: 'y',
                maintainAspectRatio: false,
                animation: false,
                layout: {padding: {right: 45}},
                datasets: {bar: {categoryPercentage: 0.7, barPercentage: 1}},
                interaction: {mode: 'index', axis: 'y', intersect: false},
                plugins: {
                    legend: legend,
                    mclPlotHeight: {height: plotHeight},
                    tooltip: {
                        callbacks: {
                            footer: function (items) {
                                var total = items.reduce(function (sum, item) {
                                    return sum + item.parsed.x;
                                }, 0);
                                return header[header.length - 1] + ': ' + numberFormat.format(total);
                            }
                        }
                    }
                },
                scales: {
                    x: {stacked: true, beginAtZero: true},
                    y: {stacked: true, grid: {display: false}, ticks: {autoSkip: false}}
                }
            }
        });
    }

    // Rows: ["Date", categories..., "Total"], then [date, average of every category..., total average]
    function drawAverageDevelopmentChart(json, maxDelta) {
        var rows = JSON.parse(json);
        var header = rows.shift();
        var canvas = createCanvas('average_consumption_development_chart_div', 400);
        if (!canvas || rows.length === 0) {
            return;
        }

        var totals = rows.map(function (row) {
            return Number(row[row.length - 1]);
        });
        var y = {stacked: true, beginAtZero: true};
        // Limit the y-axis to the last total + max delta, the first days fluctuate a lot
        if (maxDelta > 0) {
            y.max = Math.ceil(totals[totals.length - 1] + maxDelta);
        }

        new Chart(canvas, {
            type: 'line',
            plugins: [fitHeight],
            data: {
                labels: rows.map(function (row) {
                    return String(row[0]);
                }),
                datasets: header.slice(1, -1).map(function (name, c) {
                    return {
                        label: name,
                        data: rows.map(function (row) {
                            return Number(row[c + 1]);
                        }),
                        fill: true,
                        backgroundColor: color(c),
                        borderColor: color(c),
                        borderWidth: 0.5,
                        pointRadius: 0
                    };
                })
            },
            options: {
                maintainAspectRatio: false,
                animation: false,
                interaction: {mode: 'index', intersect: false},
                plugins: {
                    legend: legend,
                    mclPlotHeight: {height: 260},
                    tooltip: {
                        callbacks: {
                            footer: function (items) {
                                return header[header.length - 1] + ': ' + numberFormat.format(totals[items[0].dataIndex]);
                            }
                        }
                    }
                },
                scales: {
                    x: {ticks: {maxRotation: 45, minRotation: 45, autoSkipPadding: 10}, grid: {display: false}},
                    y: y
                }
            }
        });
    }

    function drawCharts() {
        drawBarChart(js_params.daily, 'daily_chart_div');
        drawBarChart(js_params.monthly, 'monthly_chart_div');
        drawBarChart(js_params.yearly, 'yearly_chart_div');
        drawBarChart(js_params.hourly, 'hourly_chart_div');
        drawAverageDevelopmentChart(js_params.average, parseFloat(JSON.parse(js_params.average_max_delta)));
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', drawCharts);
    } else {
        drawCharts();
    }
})();
