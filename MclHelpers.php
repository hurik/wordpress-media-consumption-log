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

class MclHelpers
{

    // "2, 4,abc,43" => array(2, 4, 43)
    public static function ids($string)
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $string))));
    }

    public static function is_monitored_serial_category($cat_id)
    {
        return in_array((int) $cat_id, self::ids(MclSettings::get_monitored_categories_serials()), true);
    }

    public static function is_monitored_recurring_category($cat_id)
    {
        return in_array((int) $cat_id, self::ids(MclSettings::get_monitored_categories_recurring()), true);
    }

    public static function is_monitored_non_serial_category($cat_id)
    {
        return in_array((int) $cat_id, self::ids(MclSettings::get_monitored_categories_non_serials()), true);
    }

    public static function is_monitored_category($cat_id)
    {
        return self::is_monitored_serial_category($cat_id) || self::is_monitored_recurring_category($cat_id) || self::is_monitored_non_serial_category($cat_id);
    }

    // array("A", "B", "C") => "A, B and C"
    public static function build_list_from_array($items)
    {
        $items = array_values(array_unique($items));
        $last = array_pop($items);

        return empty($items) ? $last : implode(', ', $items) . ' ' . __('and', 'media-consumption-log') . ' ' . $last;
    }

    public static function build_all_categories_string($categories, $with_id = false)
    {
        return self::build_list_from_array(array_map(function ($category) use ($with_id) {
                            return $category->name . ($with_id ? " ({$category->term_id})" : '');
                        }, $categories));
    }

    // Links to the letter anchors of a status list: "A | B | C"
    public static function letter_nav($letters, $anchor_prefix, $separator = ' | ')
    {
        $links = array();

        foreach (array_keys($letters) as $letter) {
            $links[] = '<a href="#' . esc_attr($anchor_prefix . strtolower($letter)) . '">' . esc_html($letter) . '</a>';
        }

        return implode($separator, $links);
    }

    public static function get_last_consumed($title)
    {
        $last_post_data = self::parse_last_post_title($title);

        return count($last_post_data) == 2 ? $last_post_data[1] : $last_post_data[1] . " " . $last_post_data[2];
    }

    // "Name - Chapter 12" => array("Name - ", "Chapter", "12"), "Name - 12" => array("Name - ", "12")
    public static function parse_last_post_title($last_post_title)
    {
        $title = trim($last_post_title);
        $title_exploded = explode(MclSettings::get_other_separator(), $title);
        $status = end($title_exploded);
        $status_exploded = explode(" ", $status);
        $first_part = str_replace($status, "", $title);

        if (count($status_exploded) < 2) {
            return array($first_part, $status);
        }

        return array($first_part, $status_exploded[0], end($status_exploded));
    }

    // Admin pages are only for administrators
    public static function check_page_permission()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'media-consumption-log'));
        }
    }

    // All AJAX requests need a valid nonce and the capability manage_options (like the admin pages)
    public static function check_ajax_permission()
    {
        if (!check_ajax_referer('mcl_admin', 'nonce', false) || !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'media-consumption-log'), 403);
        }
    }

    public static function nothing_here($page_title)
    {
        ?>
        <div class="wrap">
            <h2>Media Consumption Log - <?php echo esc_html($page_title); ?></h2>
            <p><strong><?php esc_html_e('Nothing here yet!', 'media-consumption-log'); ?></strong></p>
        </div>
        <?php
    }
}
