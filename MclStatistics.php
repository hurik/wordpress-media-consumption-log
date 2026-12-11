<?php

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


defined('ABSPATH') || exit;

add_shortcode('mcl-stats', ['MclStatistics', 'build_statistics']);

// Shortcode [mcl-stats]: statistics with graphs and tables
class MclStatistics
{

    public static function build_statistics()
    {
        $data = MclData::get_data_up_to_date();

        if (!$data->cat_serial_ongoing && !$data->cat_serial_complete && !$data->cat_serial_abandoned && !$data->cat_non_serial) {
            return "<p><strong>" . esc_html__('Nothing here yet!', 'media-consumption-log') . "</strong></p>";
        }

        $daily_format = MclSettings::get_statistics_daily_date_format();
        $monthly_format = MclSettings::get_statistics_monthly_date_format();

        $js_params = [
            'daily' => self::chart_data($data, 'mcl_daily_data', fn($key) => DateTime::createFromFormat('Y-m-d', $key)->format($daily_format)),
            'monthly' => self::chart_data($data, 'mcl_monthly_data', fn($key) => DateTime::createFromFormat('Y-m-d', $key . "-01")->format($monthly_format)),
            'yearly' => self::chart_data($data, 'mcl_yearly_data', 'intval'),
            'hourly' => self::chart_data($data, 'mcl_hourly_data', fn($hour) => sprintf('%02d - %02d', $hour, $hour + 1), false),
            'average' => $data->average_consumption_development,
            'average_max_delta' => MclSettings::get_statistics_average_consumption_development_max_delta(),
        ];

        // Chart.js is part of the plugin, so no external requests
        wp_enqueue_script("chartjs", plugins_url("js/vendor/chart.umd.min.js", __FILE__), [], '4.6.3', true);
        wp_enqueue_script("mcl-statistics", plugins_url("js/mcl_statistics.js", __FILE__), ['chartjs'], MCL_VERSION, true);
        wp_localize_script("mcl-statistics", 'js_params', array_map('wp_json_encode', $js_params));

        $sections = [
            'daily-consumption-chart' => __('Daily consumption', 'media-consumption-log'),
            'hourly-consumption-chart' => __('Hourly consumption', 'media-consumption-log'),
            'monthly-consumption-chart' => __('Monthly consumption', 'media-consumption-log'),
            'yearly-consumption-chart' => __('Yearly consumption', 'media-consumption-log'),
            'total-consumption' => __('Total consumption', 'media-consumption-log'),
            'average-consumption' => __('Average consumption', 'media-consumption-log'),
            'average-consumption-development-chart' => __('Average consumption development', 'media-consumption-log'),
            'consumption-count' => __('Consumption amount', 'media-consumption-log'),
            'most-consumed' => __('Most consumed', 'media-consumption-log'),
            'milestones' => __('Milestones', 'media-consumption-log'),
        ];

        $html = "\n<div>\n  <ul>";

        foreach ($sections as $id => $title) {
            $html .= "\n    <li><a href=\"#{$id}\">" . esc_html($title) . "</a></li>";
        }

        $html .= "\n   </ul>\n</div>";

        // Charts
        foreach (['daily', 'hourly', 'monthly', 'yearly'] as $chart) {
            $html .= self::headline("{$chart}-consumption-chart", $sections["{$chart}-consumption-chart"]) . "\n<div id=\"{$chart}_chart_div\"></div>";
        }

        $days = sprintf(_n('%s day', '%s days', $data->number_of_days, 'media-consumption-log'), $data->number_of_days);
        $first_post_date = $data->first_post_date->format($daily_format);
        $total_label = esc_html__('Total', 'media-consumption-log');

        // Total and average consumption
        $total_rows = "";
        $average_rows = "";
        $sum = 0;

        foreach ($data->categories as $category) {
            $total = $data->total_consumption[$category->term_id] ?? 0;
            $unit = esc_html(MclSettings::get_unit_of_category($category));
            $name = esc_html($category->name);
            $sum += $total;

            $total_rows .= "\n    <tr><td>{$name}</td><td nowrap>{$total}</td><td nowrap>{$unit}</td></tr>";
            $average_rows .= "\n    <tr><td>{$name}</td><td nowrap>" . number_format($total / $data->number_of_days, 4) . "</td><td nowrap>{$unit}</td></tr>";
        }

        $html .= self::headline('total-consumption', $sections['total-consumption'])
                . self::table(['98%', '1%', '1%'], [esc_html__('Category', 'media-consumption-log'), '#', esc_html__('Unit', 'media-consumption-log')], $total_rows, [$total_label, $sum, ''])
                . self::since(sprintf(__('Total comsumption, since the first post on the %s (%s).', 'media-consumption-log'), $first_post_date, $days));

        $html .= self::headline('average-consumption', $sections['average-consumption'])
                . self::table(['98%', '1%', '1%'], [esc_html__('Category', 'media-consumption-log'), '&#216', esc_html__('Unit', 'media-consumption-log')], $average_rows, [$total_label, number_format($sum / $data->number_of_days, 2), ''])
                . self::since(sprintf(__('Average a day, since the first post on the %s (%s).', 'media-consumption-log'), $first_post_date, $days));

        // Average consumption development
        $html .= self::headline('average-consumption-development-chart', $sections['average-consumption-development-chart'])
                . ($data->number_of_days > 1 ? "\n<div id=\"average_consumption_development_chart_div\"></div>" : "\n<p>" . esc_html__('Average consumption development graph will be visible tomorrow.', 'media-consumption-log') . "</p>");

        // Consumption count, recurring and non serials only have a total
        $count_rows = "";

        foreach ($data->categories as $category) {
            $name = esc_html($category->name);

            if (MclHelpers::is_monitored_recurring_category($category->term_id) || MclHelpers::is_monitored_non_serial_category($category->term_id)) {
                $count_rows .= "\n    <tr><td nowrap colspan=\"4\">{$name}</td><td nowrap>{$category->mcl_tags_count}</td></tr>";
            } else {
                $count_rows .= "\n    <tr><td nowrap>{$name}</td><td nowrap>{$category->mcl_tags_count_ongoing}</td><td nowrap>{$category->mcl_tags_count_complete}</td><td nowrap>{$category->mcl_tags_count_abandoned}</td><td nowrap>{$category->mcl_tags_count}</td></tr>";
            }
        }

        $html .= self::headline('consumption-count', $sections['consumption-count'])
                . self::table(['20%', '20%', '20%', '20%', '20%'], [esc_html__('Category', 'media-consumption-log'), esc_html__('Running', 'media-consumption-log'), esc_html__('Complete', 'media-consumption-log'), esc_html__('Abandoned', 'media-consumption-log'), $total_label], $count_rows, [$total_label, $data->tags_count_ongoing, $data->tags_count_complete, $data->tags_count_abandoned, $data->tags_count_total])
                . self::since(sprintf(__('Total count of different %s, since the first post on the %s (%s).', 'media-consumption-log'), MclHelpers::build_all_categories_string($data->categories, false), $first_post_date, $days));

        // Most consumed
        $categories = [];

        foreach ($data->categories as $category) {
            $categories[$category->term_id] = $category;
        }

        $most_consumed_rows = "";

        foreach ($data->most_consumed as $tag) {
            $units = [];

            foreach ($tag->cats as $cat_id) {
                $units[] = MclSettings::get_unit_of_category($categories[$cat_id]);
            }

            $tag_name = esc_html($tag->tag_name);
            $most_consumed_rows .= "\n    <tr><td><a href=\"" . esc_url($tag->tag_link) . "\" title=\"{$tag_name}\">{$tag_name}</a></td><td nowrap>{$tag->mcl_total}</td><td nowrap>" . esc_html(MclHelpers::build_list_from_array($units)) . "</td></tr>";
        }

        $html .= self::headline('most-consumed', $sections['most-consumed'])
                . self::table(['98%', '1%', '1%'], [esc_html__('Serial', 'media-consumption-log'), esc_html__('Count', 'media-consumption-log'), esc_html__('Unit', 'media-consumption-log')], $most_consumed_rows)
                . self::since(sprintf(__('Most consumed serials, since the first post on the %s (%s).', 'media-consumption-log'), $first_post_date, $days));

        // Milestones
        $today = new DateTime(current_time('Y-m-d'));
        $milestone_rows = "";

        foreach ($data->milestones as $milestone) {
            $milestone_date = new DateTime(substr($milestone->post_date, 0, 10));
            $days_ago = $milestone_date->diff($today)->format('%a');

            if ($days_ago == 0) {
                $ago = __('today', 'media-consumption-log');
            } else if ($days_ago == 1) {
                $ago = __('yesterday', 'media-consumption-log');
            } else {
                $ago = $days_ago . " " . __('days ago', 'media-consumption-log');
            }

            $milestone_rows .= "\n    <tr><td nowrap>" . wp_kses_post($milestone->milestone) . "</td><td><a href=\"" . esc_url($milestone->post_link) . "\">" . esc_html($milestone->post_title) . "</a></td><td nowrap>" . esc_html($milestone_date->format($daily_format)) . "<br />(" . esc_html($ago) . ")</td></tr>";
        }

        $html .= self::headline('milestones', $sections['milestones'])
                . self::table(['1%', '98%', '1%'], [esc_html__('Milestone', 'media-consumption-log'), esc_html__('Post', 'media-consumption-log'), esc_html__('Date', 'media-consumption-log')], $milestone_rows);

        return $html;
    }

    // Rows for Google Charts: header (Date, categories, annotation, Total), then label, values per category, total (annotation), total
    private static function chart_data($data, $field, $label, $intval = true)
    {
        $rows = [array_merge(["Date"], wp_list_pluck($data->categories, 'name'), ["ROLE_ANNOTATION", __('Total', 'media-consumption-log')])];
        $values = [];

        foreach ($data->categories as $category) {
            $values[] = array_values($category->$field);
        }

        foreach (array_keys(reset($data->categories)->$field) as $i => $key) {
            $row = [];

            foreach ($values as $category_values) {
                $row[] = $intval ? intval($category_values[$i]) : $category_values[$i];
            }

            $total = array_sum($row);
            $rows[] = array_merge([call_user_func($label, $key)], $row, [$total, $total]);
        }

        return $rows;
    }

    private static function headline($id, $title)
    {
        return "\n\n<h4 id=\"{$id}\">" . esc_html($title) . "</h4><hr />";
    }

    private static function since($text)
    {
        return "\n<p>" . esc_html($text) . "</p>";
    }

    // Cells are already escaped
    private static function table($widths, $head, $rows, $foot = null)
    {
        $table = "\n<table class=\"mcl_table\">"
                . "\n  <colgroup><col width=\"" . implode("\"><col width=\"", $widths) . "\"></colgroup>"
                . "\n  <thead><tr><th nowrap>" . implode("</th><th nowrap>", $head) . "</th></tr></thead>"
                . "\n  <tbody>{$rows}\n  </tbody>";

        if ($foot !== null) {
            $table .= "\n  <tfoot><tr><th nowrap>" . implode("</th><th nowrap>", $foot) . "</th></tr></tfoot>";
        }

        return $table . "\n</table>";
    }
}
