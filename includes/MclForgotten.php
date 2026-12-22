<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

// Admin page Forgotten serials: running serials without a new post for some days (settings)
class MclForgotten
{

    public static function page(): void
    {
        MclAdmin::check_page_permission();

        $data = MclData::get();
        $categories = [];

        foreach ($data->categories as $category) {
            if ($category->type == 'serial' && ($entries = self::forgotten($category->lists[MclData::RUNNING]))) {
                $categories[] = [$category, $entries];
            }
        }

        $title = __('Forgotten serials', 'media-consumption-log');

        if (empty($categories)) {
            MclAdmin::nothing_here($title);
            return;
        }

        $date_format = MclSettings::text('statistics_daily_date_format');
        $today = current_time('Y-m-d');

        MclAdmin::page_start($title);
        ?>
        <br />
        <table class="widefat">
            <colgroup><col width="1%"><col width="99%"></colgroup>
            <tr>
                <th nowrap valign="top"><strong><?php esc_html_e('Quick Navigation', 'media-consumption-log'); ?></strong></th>
                <td><?php echo implode(' | ', array_map(fn($item) => '<a href="#' . esc_attr(MclHtml::anchor($item[0]->slug)) . '">' . esc_html($item[0]->name) . '</a>', $categories)); ?></td>
            </tr>
        </table>
        <?php foreach ($categories as [$category, $entries]) { ?>
            <?php $category_url = get_category_link($category->id); ?>
            <h3 id="<?php echo esc_attr(MclHtml::anchor($category->slug)); ?>"><?php echo esc_html($category->name); ?> (<?php echo count($entries), ' ', esc_html__('of', 'media-consumption-log'), ' ', count($category->lists[MclData::RUNNING]); ?>)</h3><hr />
            <table class="widefat striped">
                <colgroup><col width="97%"><col width="1%"><col width="1%"><col width="1%"></colgroup>
                <thead>
                    <tr>
                        <th nowrap><strong><?php esc_html_e('Name', 'media-consumption-log'); ?></strong></th>
                        <th nowrap><strong><?php esc_html_e('Last Post', 'media-consumption-log'); ?></strong></th>
                        <th nowrap><strong><?php esc_html_e('Date', 'media-consumption-log'); ?></strong></th>
                        <th nowrap><strong><?php esc_html_e('Elapsed time', 'media-consumption-log'); ?></strong></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $entry) { ?>
                        <?php $tag = $data->tags[$entry->tag]; ?>
                        <tr>
                            <td><a href="<?php echo esc_url(add_query_arg('tag', $tag->slug, $category_url)); ?>" title="<?php echo esc_attr($tag->name); ?>"><?php echo esc_html($tag->name); ?></a></td>
                            <td nowrap><a href="<?php echo esc_url($entry->link); ?>" title="<?php echo esc_attr($entry->title); ?>"><?php echo esc_html(MclTitle::last_consumed($entry->title)); ?></a></td>
                            <td nowrap><?php echo esc_html(mysql2date($date_format, $entry->date)); ?></td>
                            <td nowrap><?php echo esc_html(self::elapsed_time($entry->date, $today)); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>
        <?php
        MclAdmin::page_end();
    }

    // Entries with the last post at least "Minimal count of days" ago, longest forgotten first
    private static function forgotten(array $entries): array
    {
        $now = new DateTime(current_time('Y-m-d H:i:s'));
        $min_days = MclSettings::count('forgotten_min_days');
        $forgotten = [];

        foreach ($entries as $entry) {
            $days = $now->diff(new DateTime($entry->date))->days + 1;

            if ($days >= $min_days) {
                $forgotten[] = [$days, $entry];
            }
        }

        usort($forgotten, fn($a, $b) => $b[0] <=> $a[0]);

        return array_column($forgotten, 1);
    }

    // Time between two days: ("2025-10-03", "2026-12-14") => "1 year, 2 months, 11 days"
    private static function elapsed_time(string $from, string $to): string
    {
        $diff = (new DateTime(substr($from, 0, 10)))->diff(new DateTime(substr($to, 0, 10)));
        $parts = [];

        if ($diff->y > 0) {
            $parts[] = sprintf(_n('%s year', '%s years', $diff->y, 'media-consumption-log'), $diff->y);
        }

        if ($diff->m > 0) {
            $parts[] = sprintf(_n('%s month', '%s months', $diff->m, 'media-consumption-log'), $diff->m);
        }

        if ($diff->d > 0) {
            $parts[] = sprintf(_n('%s day', '%s days', $diff->d, 'media-consumption-log'), $diff->d);
        }

        return empty($parts) ? __('today', 'media-consumption-log') : implode(', ', $parts);
    }
}
