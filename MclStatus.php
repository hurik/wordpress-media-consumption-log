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

add_shortcode('mcl', ['MclStatus', 'build_status']);

// Shortcode [mcl]: list of all serials, recurring and non serials
class MclStatus
{

    public static function build_status()
    {
        $data = MclData::get_data();

        if (!$data->cat_serial_ongoing && !$data->cat_serial_complete && !$data->cat_serial_abandoned && !$data->cat_non_serial) {
            return "<p><strong>" . esc_html__('Nothing here yet!', 'media-consumption-log') . "</strong></p>";
        }

        $states = MclSerialsStatus::get_states();
        $serials = $data->cat_serial_ongoing || $data->cat_serial_complete || $data->cat_serial_abandoned;
        $groups = [
            'serials' => [$serials, __('Serials', 'media-consumption-log'), 'is_monitored_serial_category'],
            'recurring' => [$data->cat_recurring, __('Recurring', 'media-consumption-log'), 'is_monitored_recurring_category'],
            'non-serials' => [$data->cat_non_serial, __('Non serials', 'media-consumption-log'), 'is_monitored_non_serial_category'],
        ];
        $html = "";

        // Navigation tables
        foreach ($groups as $group => $g) {
            if (!$g[0]) {
                continue;
            }

            $html .= "<h4><a href=\"#{$group}\" style=\"font-size: 120%;\">" . esc_html($g[1]) . "</a></h4>"
                    . "\n<table class=\"mcl_table\">"
                    . ($group == 'serials' ? "\n  <colgroup><col width=\"1%\"><col width=\"1%\"><col width=\"98%\"></colgroup>" : "\n  <colgroup><col width=\"1%\"><col width=\"98%\"></colgroup>")
                    . "\n  <thead><tr><th nowrap><strong>" . esc_html__('Category', 'media-consumption-log') . "</strong></th>"
                    . ($group == 'serials' ? "<th nowrap><strong>" . esc_html__('State', 'media-consumption-log') . "</strong></th>" : "")
                    . "<th nowrap><strong>" . esc_html__('Quick Navigation', 'media-consumption-log') . "</strong></th></tr></thead>"
                    . "\n  <tbody>";

            foreach (self::get_categories($data, $g[2]) as $category) {
                $anchor = "mediastatus-" . esc_attr($category->slug);
                $category_link = "<strong><a href=\"#{$anchor}\">" . esc_html($category->name) . "</a></strong>";

                if ($group != 'serials') {
                    $html .= "\n    <tr><td nowrap>{$category_link}</td><td>" . MclHelpers::letter_nav($category->mcl_tags_ongoing, "mediastatus-{$category->slug}-") . "</td></tr>";
                    continue;
                }

                // One row per state, category name only in the first row
                foreach ($states as $s) {
                    $letters = $category->{'mcl_tags_' . $s['key']};

                    if (!empty($letters)) {
                        $html .= "\n    <tr><td nowrap>{$category_link}</td>"
                                . "<td nowrap><a href=\"#{$anchor}-{$s['key']}\">" . esc_html($s['label']) . "</a></td>"
                                . "<td>" . MclHelpers::letter_nav($letters, "mediastatus-{$category->slug}-{$s['key']}-") . "</td></tr>";
                        $category_link = "";
                    }
                }
            }

            $html .= "\n  </tbody>"
                    . "\n</table>";
        }

        // Lists
        foreach ($groups as $group => $g) {
            if (!$g[0]) {
                continue;
            }

            $html .= "\n\n" . ($group == 'non-serials' ? "<br />" : "") . "<h4 id=\"{$group}\">" . esc_html($g[1]) . "</h4><hr />";

            foreach (self::get_categories($data, $g[2]) as $category) {
                $html .= "\n\n<h5 id=\"mediastatus-" . esc_attr($category->slug) . "\">" . esc_html($category->name) . " ({$category->mcl_tags_count})</h5><hr />";

                if ($group == 'serials') {
                    foreach ($states as $s) {
                        $letters = $category->{'mcl_tags_' . $s['key']};

                        if (!empty($letters)) {
                            $html .= "\n<h6 id=\"mediastatus-" . esc_attr($category->slug) . "-{$s['key']}\">" . esc_html($s['label']) . " (" . $category->{'mcl_tags_count_' . $s['key']} . ")</h6>"
                                    . self::create_table($data, $category, $letters, "mediastatus-{$category->slug}-{$s['key']}-", $s['key'] == 'ongoing');
                        }
                    }
                } else if (!empty($category->mcl_tags_ongoing)) {
                    $html .= self::create_table($data, $category, $category->mcl_tags_ongoing, "mediastatus-{$category->slug}-", $group == 'recurring', $group == 'non-serials');
                }
            }
        }

        return $html . "\n\n<div class=\"mcl_css_back_to_top\">^</div>";
    }

    // Monitored categories of a type (MclHelpers::is_monitored_*_category) with at least one tag
    private static function get_categories($data, $is_monitored)
    {
        return array_filter($data->categories, fn($category) => MclHelpers::$is_monitored($category->term_id) && $category->mcl_tags_count != 0);
    }

    // Table of the tags sorted by letters, non serials only show the name with a link to the post
    private static function create_table($data, $category, $letters, $anchor_prefix, $with_last, $non_serial = false)
    {
        $category_url = get_category_link($category->term_id);
        $cols = $non_serial ? ['1%', '99%'] : ($with_last ? ['1%', '98%', '1%', '1%'] : ['1%', '99%', '1%']);

        $table = "\n<div>\n  " . MclHelpers::letter_nav($letters, $anchor_prefix) . "\n</div><br />"
                . "\n<table class=\"mcl_table\">"
                . "\n  <colgroup><col width=\"" . implode("\"><col width=\"", $cols) . "\"></colgroup>"
                . "\n  <thead><tr><th></th><th>" . esc_html__('Name', 'media-consumption-log') . "</th>"
                . ($non_serial ? "" : "<th nowrap style=\"text-align:center;\">" . esc_html__('Consumed', 'media-consumption-log') . "</th>")
                . ($with_last ? "<th nowrap>" . esc_html__('Last', 'media-consumption-log') . "</th>" : "")
                . "</tr></thead>"
                . "\n  <tbody>";

        foreach ($letters as $letter => $tags) {
            foreach (array_values($tags) as $i => $tag) {
                $tag_data = $data->tags[$tag->tag_term_id];
                $tag_name = esc_html($tag_data->tag_name);
                $post_link = isset($tag->post_link) ? "<a href=\"" . esc_url($tag->post_link) . "\" title=\"" . esc_attr($tag->post_title) . "\">" : "";

                $table .= "\n    <tr><th nowrap>" . ($i == 0 ? "<div id=\"" . esc_attr($anchor_prefix . strtolower($letter)) . "\">" . esc_html($letter) . " (" . count($tags) . ")</div>" : "") . "</th>";

                if ($non_serial) {
                    $table .= "<td>{$post_link}{$tag_name}</a></td></tr>";
                    continue;
                }

                $table .= "<td><a href=\"" . esc_url($category_url . "?tag=" . $tag_data->tag_slug) . "\" title=\"{$tag_name}\">{$tag_name}</a></td>"
                        . "<td nowrap style=\"text-align:center;\">" . ($tag_data->mcl_total != 0 ? $tag_data->mcl_total_in_cats[$category->term_id] : "-") . "</td>"
                        . ($with_last ? "<td nowrap>{$post_link}" . esc_html(MclHelpers::get_last_consumed($tag->post_title)) . "</a></td>" : "")
                        . "</tr>";
            }
        }

        return $table . "\n  </tbody>\n</table>";
    }
}
