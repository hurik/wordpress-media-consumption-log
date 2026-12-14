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

    // Capability for the admin pages and AJAX actions
    const CAPABILITY = 'manage_options';
    // Nonce action of the AJAX requests (js/mcl_admin.js sends it as "nonce")
    const NONCE_ACTION = 'mcl_admin';
    // Prefix of the HTML anchors of the categories
    const ANCHOR_PREFIX = 'mediastatus-';

    // "animes" => "mediastatus-animes"
    public static function anchor($slug)
    {
        return self::ANCHOR_PREFIX . $slug;
    }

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
        return self::build_list_from_array(array_map(fn($category) => $category->name . ($with_id ? " ({$category->term_id})" : ''), $categories));
    }

    // Links to the letter anchors of a status list: "A | B | C"
    public static function letter_nav($letters, $anchor_prefix, $separator = ' | ')
    {
        $links = [];

        foreach (array_keys($letters) as $letter) {
            $links[] = '<a href="#' . esc_attr($anchor_prefix . strtolower($letter)) . '">' . esc_html($letter) . '</a>';
        }

        return implode($separator, $links);
    }

    /**
     * Time between two days in years, months and days: ("2025-10-03", "2026-12-14") => "1 year, 2 months, 11 days"
     *
     * @param string $from "Y-m-d" or "Y-m-d H:i:s", only the day is used
     * @param string $to   "Y-m-d" or "Y-m-d H:i:s", only the day is used
     * @return string
     */
    public static function elapsed_time($from, $to)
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

        return empty($parts) ? __('today', 'media-consumption-log') : implode(", ", $parts);
    }

    // Button which scrolls to the top (js/mcl_back_to_top.js, css/mcl_back_to_top.css)
    public static function back_to_top_button()
    {
        return '<button type="button" class="mcl_css_back_to_top" title="' . esc_attr__('Back to top', 'media-consumption-log') . '" aria-label="' . esc_attr__('Back to top', 'media-consumption-log') . '"></button>';
    }

    // Admin pages are only for administrators
    public static function check_page_permission()
    {
        if (!current_user_can(self::CAPABILITY)) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'media-consumption-log'));
        }
    }

    // All AJAX requests need a valid nonce and the capability manage_options (like the admin pages)
    public static function check_ajax_permission()
    {
        if (!check_ajax_referer(self::NONCE_ACTION, 'nonce', false) || !current_user_can(self::CAPABILITY)) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'media-consumption-log'), 403);
        }
    }

    public static function nothing_here($page_title)
    {
        self::template('nothing-here', ['page_title' => $page_title]);
    }

    // Prints templates/<name>.php, the keys of $vars are the variables in the template
    public static function template($name, $vars = [])
    {
        extract($vars, EXTR_SKIP);
        include __DIR__ . "/templates/{$name}.php";
    }
}
