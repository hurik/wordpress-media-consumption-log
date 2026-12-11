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

google.load('visualization', '1.0', {
    'packages': ['corechart']
});

google.setOnLoadCallback(drawCharts);

// Labels in the first column are always strings
function parseChartData(json) {
    var array = JSON.parse(json);

    for (var i = 1; i < array.length; i++) {
        array[i][0] = array[i][0] + "";
    }

    return array;
}

// Stacked bar chart, the transparent bar shows the total as annotation
function drawBarChart(json, element) {
    var array = parseChartData(json);
    array[0][array[0].length - 2] = {role: 'annotation'};

    var data = google.visualization.arrayToDataTable(array);
    var series = {};

    series[data.getNumberOfColumns() - 3] = {
        color: 'transparent',
        type: "bar",
        targetAxisIndex: 1,
        visibleInLegend: false
    };

    new google.visualization.BarChart(document.getElementById(element)).draw(data, {
        annotations: {
            textStyle: {
                color: '#000000',
                fontSize: 9,
                bold: true
            },
            highContrast: true,
            alwaysOutside: true,
            stemColor: 'transparent',
            stemLength: 3
        },
        bar: {
            groupWidth: '70%'
        },
        chartArea: {
            left: 70,
            top: 80,
            width: '100%',
            height: data.getNumberOfRows() * 15
        },
        height: data.getNumberOfRows() * 15 + 100,
        isStacked: true,
        focusTarget: 'category',
        legend: {
            position: 'top',
            maxLines: 4,
            alignment: 'center'
        },
        width: '100%',
        series: series
    });
}

function drawAverageDevelopmentChart() {
    var array = parseChartData(js_params.average);
    var data = google.visualization.arrayToDataTable(array);
    var series = {};

    series[data.getNumberOfColumns() - 2] = {
        color: 'transparent',
        targetAxisIndex: 1,
        pointsVisible: false,
        visibleInLegend: false
    };

    var options = {
        height: 400,
        legend: {
            position: 'top',
            maxLines: 4,
            alignment: 'center'
        },
        bar: {
            groupWidth: '100%'
        },
        focusTarget: 'category',
        chartArea: {
            left: 50,
            top: 80,
            width: '90%',
            height: 260
        },
        isStacked: true,
        hAxis: {
            slantedText: true,
            slantedTextAngle: 45
        },
        lineWidth: 0.1,
        areaOpacity: 1,
        series: series
    };

    // Limit the y-axis to the last total + max delta
    if (parseFloat(js_params.average_max_delta) > 0) {
        var last_row = array[array.length - 1];

        options.vAxis = {
            viewWindow: {
                max: last_row[last_row.length - 1] + parseFloat(js_params.average_max_delta)
            }
        };
    }

    new google.visualization.AreaChart(document.getElementById('average_consumption_development_chart_div')).draw(data, options);
}

function drawCharts() {
    drawBarChart(js_params.daily, 'daily_chart_div');
    drawBarChart(js_params.monthly, 'monthly_chart_div');
    drawBarChart(js_params.yearly, 'yearly_chart_div');
    drawBarChart(js_params.hourly, 'hourly_chart_div');
    drawAverageDevelopmentChart();
}

jQuery(function ($) {
    $(window).on("resize", drawCharts);
});
