<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

// Admin page Serials Status: running, complete or abandoned serials
class MclSerialsStatus
{

    // AJAX: running serials have no row in the table
    public static function ajax_change_status(): void
    {
        global $wpdb;

        MclAdmin::check_ajax_permission();

        $table = $wpdb->prefix . MclData::STATUS_TABLE;
        $ids = ['tag_id' => absint($_POST['tag_id'] ?? 0), 'cat_id' => absint($_POST['cat_id'] ?? 0)];
        $status = absint($_POST['complete'] ?? MclData::RUNNING);

        if ($status == MclData::COMPLETE || $status == MclData::ABANDONED) {
            $wpdb->replace($table, $ids + ['status' => $status], '%d');
        } else {
            $wpdb->delete($table, $ids, '%d');
        }

        MclData::rebuild();

        wp_send_json_success();
    }

    public static function page(): void
    {
        MclAdmin::check_page_permission();

        $data = MclData::get();
        $categories = array_filter($data->categories, fn($category) => $category->type == 'serial' && MclData::count($category) > 0);
        $title = __('Serials Status', 'media-consumption-log');

        if (empty($categories)) {
            MclAdmin::nothing_here($title);
            return;
        }

        MclAdmin::page_start($title);
        ?>
        <br />
        <table class="widefat striped">
            <colgroup><col width="1%"><col width="1%"><col width="98%"></colgroup>
            <thead>
                <tr>
                    <th><strong><?php esc_html_e('Category', 'media-consumption-log'); ?></strong></th>
                    <th><strong><?php esc_html_e('State', 'media-consumption-log'); ?></strong></th>
                    <th><strong><?php esc_html_e('Quick Navigation', 'media-consumption-log'); ?></strong></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $category) { ?>
                    <?php $first = true; ?>
                    <?php foreach (self::states($data, $category) as $key => [$label, $letters]) { ?>
                        <?php $anchor = MclHtml::anchor($category->slug); ?>
                        <tr>
                            <th nowrap valign="top"><?php if ($first) { ?><strong><a href="#<?php echo esc_attr($anchor); ?>"><?php echo esc_html($category->name); ?></a></strong><?php } ?></th>
                            <td nowrap><a href="#<?php echo esc_attr("{$anchor}-{$key}"); ?>"><?php echo esc_html($label); ?></a></td>
                            <td><?php echo MclHtml::letter_nav($letters, "{$anchor}-{$key}-"); ?></td>
                        </tr>
                        <?php $first = false; ?>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
        <?php
        foreach ($categories as $category) {
            $anchor = MclHtml::anchor($category->slug);

            echo '<h3 id="', esc_attr($anchor), '">', esc_html($category->name), '</h3><hr />';

            foreach (self::states($data, $category) as $key => [$label, $letters, $status]) {
                echo '<h4 id="', esc_attr("{$anchor}-{$key}"), '">', esc_html($label), '</h4>',
                '<div>', MclHtml::letter_nav($letters, "{$anchor}-{$key}-"), '</div><br />';
                self::table($data, $category, $letters, $status, "{$anchor}-{$key}-");
            }
        }

        MclAdmin::page_end();
    }

    /**
     * States of a category with serials
     *
     * @return array[] key of the anchor => [label, entries by letter, status]
     */
    private static function states(object $data, object $category): array
    {
        $states = [];

        foreach (MclData::STATES as $status => $key) {
            if (!empty($category->lists[$status])) {
                $states[$key] = [MclData::state_label($status), MclHtml::by_letter($category->lists[$status], $data->tags), $status];
            }
        }

        return $states;
    }

    // Serials of a category in one state with the buttons to change the state
    private static function table(object $data, object $category, array $letters, int $status, string $anchor_prefix): void
    {
        $date_format = MclSettings::text('statistics_daily_date_format');
        ?>
        <table class="widefat striped">
            <colgroup><col width="1%"><col width="96%"><col width="1%"><col width="1%"><col width="1%"></colgroup>
            <thead>
                <tr>
                    <th></th>
                    <th nowrap><strong><?php esc_html_e('Name', 'media-consumption-log'); ?></strong></th>
                    <th nowrap><strong><?php esc_html_e('Last Post', 'media-consumption-log'); ?></strong></th>
                    <th nowrap><strong><?php esc_html_e('Date', 'media-consumption-log'); ?></strong></th>
                    <th nowrap><strong><?php esc_html_e('Change State', 'media-consumption-log'); ?></strong></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($letters as $letter => $entries) { ?>
                    <?php foreach ($entries as $i => $entry) { ?>
                        <?php $tag = $data->tags[$entry->tag]; ?>
                        <tr<?php if ($i == 0) { ?> id="<?php echo esc_attr($anchor_prefix . strtolower($letter)); ?>"<?php } ?>>
                            <th nowrap valign="top"><?php if ($i == 0) { echo esc_html($letter); } ?></th>
                            <td><a href="<?php echo esc_url($tag->link); ?>" title="<?php echo esc_attr($tag->name); ?>"><?php echo esc_html($tag->name); ?></a></td>
                            <td nowrap><a href="<?php echo esc_url($entry->link); ?>" title="<?php echo esc_attr($entry->title); ?>"><?php echo esc_html(MclTitle::last_consumed($entry->title)); ?></a></td>
                            <td nowrap><?php echo esc_html(mysql2date($date_format, $entry->date)); ?></td>
                            <td nowrap><?php echo implode(' - ', self::state_buttons($entry->tag, $category->id, $status)); ?></td>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
        <?php
    }

    private static function state_buttons(int $tag_id, int $cat_id, int $current): array
    {
        $buttons = [];

        foreach (array_keys(MclData::STATES) as $status) {
            if ($status != $current) {
                $buttons[] = "<button type=\"button\" class=\"button-link mcl_css_complete\" data-tag=\"{$tag_id}\" data-cat=\"{$cat_id}\" data-status=\"{$status}\">" . esc_html(MclData::state_label($status)) . '</button>';
            }
        }

        return $buttons;
    }
}
