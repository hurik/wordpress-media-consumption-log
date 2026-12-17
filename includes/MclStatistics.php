<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

// Shortcode [mcl-stats]: charts (js/mcl_statistics.js) and tables, the ranges end today
class MclStatistics
{

    public static function shortcode(): string
    {
        MclHtml::enqueue(false);

        $data = MclData::get();

        if (empty(MclStatus::groups($data))) {
            return '<p><strong>' . esc_html__('Nothing here yet!', 'media-consumption-log') . '</strong></p>';
        }

        $days = MclData::days($data->first_day, current_time('Y-m-d'));
        $day_count = max(1, count($days));
        $sums = self::daily_sums($data, $days);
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
        // First post and number of days, for the texts below the tables
        $since = [
            self::format_day($data->first_day, MclSettings::text('statistics_daily_date_format')),
            sprintf(_n('%s day', '%s days', $day_count, 'media-consumption-log'), $day_count),
        ];

        self::enqueue_charts($data, $days, $sums);

        ob_start();

        echo "\n<div>\n  <ul>";

        foreach ($sections as $id => $title) {
            echo "\n    <li><a href=\"#{$id}\">", esc_html($title), '</a></li>';
        }

        echo "\n   </ul>\n</div>";

        foreach (['daily', 'hourly', 'monthly', 'yearly'] as $chart) {
            self::headline("{$chart}-consumption-chart", $sections["{$chart}-consumption-chart"]);
            echo "\n<div id=\"{$chart}_chart_div\"></div>";
        }

        self::headline('total-consumption', $sections['total-consumption']);
        self::consumption_table($data, $sums, '#', fn($sum) => $sum, fn($sum) => $sum);
        self::since(__('Total consumption, since the first post on the %s (%s).', 'media-consumption-log'), ...$since);

        self::headline('average-consumption', $sections['average-consumption']);
        self::consumption_table($data, $sums, '&#216;', fn($sum) => number_format($sum / $day_count, 4), fn($sum) => number_format($sum / $day_count, 2));
        self::since(__('Average a day, since the first post on the %s (%s).', 'media-consumption-log'), ...$since);

        // The chart needs at least two days
        self::headline('average-consumption-development-chart', $sections['average-consumption-development-chart']);
        echo count($days) > 1 ? "\n<div id=\"average_consumption_development_chart_div\"></div>" : "\n<p>" . esc_html__('Average consumption development graph will be visible tomorrow.', 'media-consumption-log') . '</p>';

        self::headline('consumption-count', $sections['consumption-count']);
        self::consumption_count($data);
        self::since(__('Total count of different %s, since the first post on the %s (%s).', 'media-consumption-log'), MclHtml::enumeration(array_column($data->categories, 'name')), ...$since);

        self::headline('most-consumed', $sections['most-consumed']);
        self::most_consumed($data);
        self::since(__('Most consumed serials, since the first post on the %s (%s).', 'media-consumption-log'), ...$since);

        self::headline('milestones', $sections['milestones']);
        self::milestones($data);

        return ob_get_clean();
    }

    /**
     * Sums of mcl_number per category and day since the first post (index 0) until today
     *
     * @return int[][] category id => sums
     */
    private static function daily_sums(object $data, array $days): array
    {
        $sums = [];

        foreach ($data->categories as $cat_id => $category) {
            $sums[$cat_id] = array_pad(array_slice(array_map('intval', explode(',', $category->daily)), 0, count($days)), count($days), 0);
        }

        return $sums;
    }

    // Data of the charts as JavaScript variable mclStatistics
    private static function enqueue_charts(object $data, array $days, array $sums): void
    {
        $daily_format = MclSettings::text('statistics_daily_date_format');
        $monthly_format = MclSettings::text('statistics_monthly_date_format');
        $months = [];
        $years = [];

        foreach ($sums as $cat_id => $values) {
            foreach ($values as $i => $sum) {
                $months[$cat_id][substr($days[$i], 0, 7)] = ($months[$cat_id][substr($days[$i], 0, 7)] ?? 0) + $sum;
                $years[$cat_id][substr($days[$i], 0, 4)] = ($years[$cat_id][substr($days[$i], 0, 4)] ?? 0) + $sum;
            }
        }

        // Newest first, the daily chart only covers the days since the first post
        $day_count = MclSettings::count('statistics_daily_count');
        $chart_days = array_reverse($day_count ? array_slice($days, -$day_count) : $days);
        $chart_months = self::periods(current_time('Y-m'), substr($data->first_day, 0, 7), MclSettings::count('statistics_monthly_count'), 'month');
        $chart_years = self::periods(current_time('Y'), substr($data->first_day, 0, 4), MclSettings::count('statistics_yearly_count'), 'year');
        $day_index = array_flip($days);

        $charts = [
            'daily' => self::chart($sums, $chart_days, fn($values, $day) => $values[$day_index[$day]], fn($day) => self::format_day($day, $daily_format)),
            'hourly' => self::chart(array_column($data->categories, 'hourly'), range(0, 23), fn($values, $hour) => $values[$hour], fn($hour) => sprintf('%02d - %02d', $hour, $hour + 1)),
            'monthly' => self::chart($months, $chart_months, fn($values, $month) => $values[$month] ?? 0, fn($month) => self::format_day("{$month}-01", $monthly_format)),
            'yearly' => self::chart($years, $chart_years, fn($values, $year) => $values[$year] ?? 0, 'intval'),
            'average' => self::average_development($sums, $days, $daily_format),
        ];

        wp_enqueue_script('chartjs', MCL_URL . 'js/vendor/chart.umd.min.js', [], '4.6.3', true);
        wp_enqueue_script('mcl-statistics', MCL_URL . 'js/mcl_statistics.js', ['chartjs'], MCL_VERSION, true);
        wp_add_inline_script('mcl-statistics', 'var mclStatistics = ' . wp_json_encode([
            'categories' => array_column(array_values($data->categories), 'name'),
            'total' => __('Total', 'media-consumption-log'),
            'maxDelta' => MclSettings::number('statistics_average_consumption_development_max_delta'),
            'charts' => $charts,
        ]) . ';', 'before');
    }

    // Labels and the values of every category: ["labels" => [...], "values" => [[category 1], [category 2], ...]]
    private static function chart(array $values, array $keys, callable $value, callable $label): array
    {
        return [
            'labels' => array_map($label, $keys),
            'values' => array_values(array_map(fn($category_values) => array_map(fn($key) => $value($category_values, $key), $keys), $values)),
        ];
    }

    // Average per day of every category and in total since the first post, oldest first
    private static function average_development(array $sums, array $days, string $date_format): array
    {
        $values = [];
        $totals = array_fill(0, count($days), 0);

        foreach ($sums as $category_sums) {
            $sum = 0;
            $averages = [];

            foreach ($category_sums as $i => $day_sum) {
                $sum += $day_sum;
                $totals[$i] += $sum;
                $averages[] = round($sum / ($i + 1), 2);
            }

            $values[] = $averages;
        }

        return [
            'labels' => array_map(fn($day) => self::format_day($day, $date_format), $days),
            'values' => $values,
            'totals' => array_map(fn($total, $i) => round($total / ($i + 1), 2), $totals, array_keys($totals)),
        ];
    }

    /**
     * Months ("Y-m") or years ("Y") back from the current one, newest first
     *
     * @param int $count Number of periods, 0 = back to the first post
     */
    private static function periods(string $current, string $first, int $count, string $unit): array
    {
        $format = $unit == 'year' ? 'Y' : 'Y-m';
        $date = new DateTime($unit == 'year' ? "{$current}-01-01" : "{$current}-01");
        $periods = [];

        do {
            $periods[] = $period = $date->format($format);
            $date->modify("-1 {$unit}");
        } while ($count ? count($periods) < $count : $period > $first);

        return $periods;
    }

    private static function format_day(string $day, string $format): string
    {
        return (new DateTime($day))->format($format);
    }

    private static function headline(string $id, string $title): void
    {
        echo "\n\n<h4 id=\"{$id}\">", esc_html($title), '</h4><hr />';
    }

    private static function since(string $text, string ...$values): void
    {
        echo "\n<p>", esc_html(sprintf($text, ...$values)), '</p>';
    }

    // Total or average per category with unit
    private static function consumption_table(object $data, array $sums, string $head, callable $value, callable $total): void
    {
        $rows = [];
        $all = 0;

        foreach ($data->categories as $id => $category) {
            $sum = array_sum($sums[$id]);
            $all += $sum;
            $rows[] = [self::td(esc_html($category->name), false), self::td($value($sum)), self::td(esc_html(MclSettings::unit($id, $category->name)))];
        }

        self::table(['98%', '1%', '1%'], [esc_html__('Category', 'media-consumption-log'), $head, esc_html__('Unit', 'media-consumption-log')], $rows, [esc_html__('Total', 'media-consumption-log'), $total($all), '']);
    }

    // Number of serials per status, recurring and non serials only have a total
    private static function consumption_count(object $data): void
    {
        $rows = [];
        $totals = [0, 0, 0, 0];

        foreach ($data->categories as $category) {
            $counts = array_map('count', $category->lists);
            $counts[] = array_sum($counts);
            $totals = array_map(fn($total, $count) => $total + $count, $totals, $counts);
            $name = esc_html($category->name);
            $rows[] = $category->type == 'serial' ? array_map([self::class, 'td'], array_merge([$name], $counts)) : [self::td($name, true, ' colspan="4"'), self::td(end($counts))];
        }

        $total = esc_html__('Total', 'media-consumption-log');
        $head = [esc_html__('Category', 'media-consumption-log'), esc_html__('Running', 'media-consumption-log'), esc_html__('Complete', 'media-consumption-log'), esc_html__('Abandoned', 'media-consumption-log'), $total];

        self::table(['20%', '20%', '20%', '20%', '20%'], $head, $rows, array_merge([$total], $totals));
    }

    private static function most_consumed(object $data): void
    {
        $rows = [];

        foreach (array_slice($data->tags, 0, MclSettings::count('statistics_most_consumed_count'), true) as $tag) {
            $units = array_map(fn($cat_id) => MclSettings::unit($cat_id, $data->categories[$cat_id]->name), array_keys($tag->cats));
            $name = esc_html($tag->name);
            $rows[] = [self::td("<a href=\"" . esc_url($tag->link) . "\" title=\"{$name}\">{$name}</a>", false), self::td($tag->total), self::td(esc_html(MclHtml::enumeration($units)))];
        }

        self::table(['98%', '1%', '1%'], [esc_html__('Serial', 'media-consumption-log'), esc_html__('Count', 'media-consumption-log'), esc_html__('Unit', 'media-consumption-log')], $rows);
    }

    private static function milestones(object $data): void
    {
        $date_format = MclSettings::text('statistics_daily_date_format');
        $today = new DateTime(current_time('Y-m-d'));
        $rows = [];

        foreach ($data->milestones as $milestone) {
            $day = new DateTime(substr($milestone->date, 0, 10));

            $rows[] = [
                self::td(implode('<br />', array_map([self::class, 'milestone_part'], $milestone->parts))),
                self::td('<a href="' . esc_url($milestone->link) . '">' . esc_html($milestone->title) . '</a>', false),
                self::td(esc_html($day->format($date_format)) . '<br />(' . esc_html(self::days_ago((int) $day->diff($today)->days)) . ')'),
            ];
        }

        self::table(['1%', '98%', '1%'], [esc_html__('Milestone', 'media-consumption-log'), esc_html__('Post', 'media-consumption-log'), esc_html__('Date', 'media-consumption-log')], $rows);
    }

    private static function milestone_part(array $part): string
    {
        [$type, $number] = $part;

        switch ($type) {
            case 'years':
                return esc_html(sprintf(_n('%s year', '%s years', $number, 'media-consumption-log'), $number));
            case 'posts':
                return esc_html(sprintf(_n('%s post', '%s posts', $number, 'media-consumption-log'), $number));
            case 'count':
                return "({$number})";
            default:
                return (string) $number;
        }
    }

    private static function days_ago(int $days): string
    {
        if ($days == 0) {
            return __('today', 'media-consumption-log');
        }

        return $days == 1 ? __('yesterday', 'media-consumption-log') : $days . ' ' . __('days ago', 'media-consumption-log');
    }

    // Cell of the tables, the content is escaped already
    private static function td($content, bool $nowrap = true, string $attributes = ''): string
    {
        return '<td' . ($nowrap ? ' nowrap' : '') . $attributes . '>' . $content . '</td>';
    }

    /**
     * @param string[]   $widths Width of every column
     * @param string[]   $head   Escaped
     * @param string[][] $rows   Cells of every row (MclStatistics::td)
     * @param string[]   $foot   Escaped, no footer when null
     */
    private static function table(array $widths, array $head, array $rows, ?array $foot = null): void
    {
        echo "\n<table class=\"mcl_table\">",
        "\n  <colgroup><col width=\"", implode('"><col width="', $widths), "\"></colgroup>",
        "\n  <thead><tr><th nowrap>", implode('</th><th nowrap>', $head), '</th></tr></thead>',
        "\n  <tbody>";

        foreach ($rows as $cells) {
            echo "\n    <tr>", implode('', $cells), '</tr>';
        }

        echo "\n  </tbody>";

        if ($foot !== null) {
            echo "\n  <tfoot><tr><th nowrap>", implode('</th><th nowrap>', $foot), '</th></tr></tfoot>';
        }

        echo "\n</table>";
    }
}
