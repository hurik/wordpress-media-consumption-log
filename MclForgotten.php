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

// Running serials without a new post for some days
class MclForgotten
{

    public static function create_page()
    {
        MclHelpers::check_page_permission();

        $data = MclData::get_data_up_to_date();
        $date_current = new DateTime(current_time("Y-m-d H:i:s"));
        $min_days = MclSettings::get_forgotten_min_days();
        $nav = [];
        $html = "";

        foreach ($data->categories as $category) {
            if (!MclHelpers::is_monitored_serial_category($category->term_id) || $category->mcl_tags_count_ongoing < 1) {
                continue;
            }

            $forgotten = [];

            foreach ($category->mcl_tags_ongoing as $tags) {
                foreach ($tags as $tag) {
                    $days = $date_current->diff(DateTime::createFromFormat("Y-m-d H:i:s", $tag->post_date))->format("%a") + 1;

                    if ($days >= $min_days) {
                        $forgotten[] = [$days, $tag];
                    }
                }
            }

            if (empty($forgotten)) {
                continue;
            }

            // Longest forgotten first
            usort($forgotten, fn($a, $b) => $a[0] < $b[0] ? 1 : -1);

            $anchor = "mediastatus-" . esc_attr($category->slug);
            $name = esc_html($category->name);
            $nav[] = "<a href=\"#{$anchor}\">{$name}</a>";

            $html .= "\n\n<div class=\"anchor\" id=\"{$anchor}\"></div><h3>{$name} (" . count($forgotten) . " " . esc_html__('of', 'media-consumption-log') . " {$category->mcl_tags_count_ongoing})</h3><hr />"
                    . "\n<table class=\"widefat\">"
                    . "\n  <colgroup><col width=\"98%\"><col width=\"1%\"><col width=\"1%\"></colgroup>"
                    . "\n  <thead><tr><th nowrap><strong>" . esc_html__('Name', 'media-consumption-log') . "</strong></th><th nowrap><strong>" . esc_html__('Last', 'media-consumption-log') . "</strong></th><th nowrap><strong>" . esc_html__('Days ago', 'media-consumption-log') . "</strong></th></tr></thead>"
                    . "\n  <tbody>";

            foreach ($forgotten as $i => $entry) {
                [$days, $tag] = $entry;
                $tag_data = $data->tags[$tag->tag_term_id];
                $tag_name = esc_html($tag_data->tag_name);

                $html .= "\n    <tr" . ($i % 2 ? " class=\"alternate\"" : "") . ">"
                        . "\n      <td><a href=\"" . esc_url($tag_data->tag_link) . "\" title=\"{$tag_name}\">{$tag_name}</a></td>"
                        . "\n      <td nowrap><a href=\"" . esc_url($tag->post_link) . "\" title=\"" . esc_attr($tag->post_title) . "\">" . esc_html(MclHelpers::get_last_consumed($tag->post_title)) . "</a></td>"
                        . "\n      <td nowrap>{$days}</td>"
                        . "\n    </tr>";
            }

            $html .= "\n  </tbody>"
                    . "\n</table>";
        }

        if (empty($nav)) {
            MclHelpers::nothing_here(__('Forgotten', 'media-consumption-log'));
            return;
        }
        ?>
        <div class="wrap">
            <h2>Media Consumption Log - <?php esc_html_e('Forgotten', 'media-consumption-log'); ?></h2><br />
            <table class="widefat">
                <colgroup>
                    <col width="1%">
                    <col width="99%">
                </colgroup>
                <tr>
                    <th nowrap valign="top"><strong><?php esc_html_e('Quick Navigation', 'media-consumption-log'); ?></strong></th>
                    <td><?php echo implode(" | ", $nav); ?></td>
                </tr>
            </table>
            <?php echo $html; ?>
            <div class="mcl_css_back_to_top">^</div>
        </div>
        <?php
    }
}
