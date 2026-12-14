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

class MclSerialsStatus
{

    // Table with the status per tag and category, only complete and abandoned are saved
    const TABLE = 'mcl_status';
    const RUNNING = 0;
    const COMPLETE = 1;
    const ABANDONED = 2;

    // Status => key used in mcl_data (mcl_tags_*) and anchors, label and anchor prefix of the letters
    public static function get_states()
    {
        return [
            self::RUNNING => ['key' => 'ongoing', 'label' => __('Running', 'media-consumption-log'), 'letter_prefix' => ''],
            self::COMPLETE => ['key' => 'complete', 'label' => __('Complete', 'media-consumption-log'), 'letter_prefix' => 'complete-'],
            self::ABANDONED => ['key' => 'abandoned', 'label' => __('Abandoned', 'media-consumption-log'), 'letter_prefix' => 'abandoned-'],
        ];
    }

    public static function change_complete_status()
    {
        global $wpdb;

        MclHelpers::check_ajax_permission();

        $ids = [
            'tag_id' => absint($_POST['tag_id'] ?? 0),
            'cat_id' => absint($_POST['cat_id'] ?? 0),
        ];
        $status = absint($_POST['complete'] ?? self::RUNNING);

        // Running serials have no entry in the table
        if ($status == self::COMPLETE || $status == self::ABANDONED) {
            $wpdb->replace($wpdb->prefix . self::TABLE, $ids + ['status' => $status], '%d');
        } else {
            $wpdb->delete($wpdb->prefix . self::TABLE, $ids, '%d');
        }

        MclData::update_data();

        wp_die();
    }

    public static function create_page()
    {
        MclHelpers::check_page_permission();

        $data = MclData::get_data();

        if (!$data->cat_serial_ongoing && !$data->cat_serial_complete && !$data->cat_serial_abandoned) {
            MclHelpers::nothing_here(__('Serials Status', 'media-consumption-log'));
            return;
        }

        $states = self::get_states();
        $nav_html = "";
        $cats_html = "";
        $nav_alternate = false;

        foreach ($data->categories as $category) {
            if (!MclHelpers::is_monitored_serial_category($category->term_id) || $category->mcl_tags_count == 0) {
                continue;
            }

            $anchor = esc_attr(MclHelpers::anchor($category->slug));
            $name = esc_html($category->name);
            $first = true;

            $cats_html .= "\n\n<div class=\"anchor\" id=\"{$anchor}\"></div><h3>{$name}</h3><hr />";

            foreach ($states as $state => $s) {
                $letters = $category->{'mcl_tags_' . $s['key']};

                if (empty($letters)) {
                    continue;
                }

                $letter_nav = MclHelpers::letter_nav($letters, MclHelpers::anchor($category->slug) . "-{$s['letter_prefix']}");

                // Navigation, category name only in the first row of a category
                $nav_html .= "\n  <tr" . ($nav_alternate ? " class=\"alternate\"" : "") . ">"
                        . "\n    <th nowrap valign=\"top\">" . ($first ? "<strong><a href=\"#{$anchor}\">{$name}</a></strong>" : "") . "</th>"
                        . "\n    <td nowrap><a href=\"#{$anchor}-{$s['key']}\">" . esc_html($s['label']) . "</a></td>"
                        . "\n    <td>{$letter_nav}</td>"
                        . "\n  </tr>";

                $first = false;
                $nav_alternate = !$nav_alternate;

                $cats_html .= "\n<div class=\"anchor\" id=\"{$anchor}-{$s['key']}\"></div><h4>" . esc_html($s['label']) . "</h4>"
                        . "\n<div>{$letter_nav}</div><br />"
                        . self::state_table($data, $category, $letters, $state, $anchor . "-" . $s['letter_prefix']);
            }
        }
        ?>
        <div class="wrap">
            <h2>Media Consumption Log - <?php esc_html_e('Serials Status', 'media-consumption-log'); ?></h2><br />
            <table class="widefat">
                <colgroup>
                    <col width="1%">
                    <col width="1%">
                    <col width="98%">
                </colgroup>
                <thead>
                    <tr>
                        <th><strong><?php esc_html_e('Category', 'media-consumption-log'); ?></strong></th>
                        <th><strong><?php esc_html_e('State', 'media-consumption-log'); ?></strong></th>
                        <th><strong><?php esc_html_e('Quick Navigation', 'media-consumption-log'); ?></strong></th>
                    </tr>
                </thead>
                <tbody>
                    <?php echo $nav_html; ?>
                </tbody>
            </table>
            <?php echo $cats_html; ?>
            <div id="mcl_loading"></div><div class="mcl_css_back_to_top">^</div>
        </div>
        <?php
    }

    // Table of the serials of a category in a state, with links to change the state
    private static function state_table($data, $category, $letters, $state, $letter_anchor)
    {
        $html = "\n<table class=\"widefat\">"
                . "\n  <colgroup><col width=\"1%\"><col width=\"97%\"><col width=\"1%\"><col width=\"1%\"></colgroup>"
                . "\n  <thead><tr><th></th><th nowrap><strong>" . esc_html__('Name', 'media-consumption-log') . "</strong></th><th nowrap><strong>" . esc_html__('Last Post', 'media-consumption-log') . "</strong></th><th nowrap><strong>" . esc_html__('Change State', 'media-consumption-log') . "</strong></th></tr></thead>"
                . "\n  <tbody>";

        $alternate = false;

        foreach ($letters as $letter => $tags) {
            foreach (array_values($tags) as $i => $tag) {
                // Anchor of the letter in the first row of a letter
                $letter_cell = $i == 0 ? "<div class=\"anchor\" id=\"{$letter_anchor}" . esc_attr(strtolower($letter)) . "\"></div><div>" . esc_html($letter) . "</div>" : "";

                $html .= "\n    <tr" . ($alternate ? " class=\"alternate\"" : "") . ">"
                        . "\n      <th nowrap valign=\"top\">{$letter_cell}</th>"
                        . self::tag_cells($data->tags[$tag->tag_term_id], $tag, $category, $state)
                        . "\n    </tr>";

                $alternate = !$alternate;
            }
        }

        return $html . "\n  </tbody>"
                . "\n</table>";
    }

    // Name, last post with date and links to the other states
    private static function tag_cells($tag_data, $tag, $category, $state)
    {
        $tag_name = esc_html($tag_data->tag_name);
        $links = [];

        foreach (self::get_states() as $new_state => $n) {
            if ($new_state != $state) {
                $links[] = "<a class=\"mcl_css_complete\" tag-id=\"{$tag->tag_term_id}\" cat-id=\"{$category->term_id}\" set-to=\"{$new_state}\">" . esc_html($n['label']) . "</a>";
            }
        }

        return "\n      <td><a href=\"" . esc_url($tag_data->tag_link) . "\" title=\"{$tag_name}\">{$tag_name}</a></td>"
                . "\n      <td nowrap><a href=\"" . esc_url($tag->post_link) . "\" title=\"" . esc_attr($tag->post_title) . "\">" . esc_html(MclTitle::last_consumed($tag->post_title)) . "</a> (" . esc_html(mysql2date(MclSettings::get_statistics_daily_date_format(), $tag->post_date)) . ")</td>"
                . "\n      <td nowrap>" . implode(" - ", $links) . "</td>";
    }
}
