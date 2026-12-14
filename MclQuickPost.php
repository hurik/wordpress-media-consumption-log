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

class MclQuickPost
{

    // AJAX: publish the next post of a serial (links in "Next Post")
    public static function post_next()
    {
        MclHelpers::check_ajax_permission();

        $tag = get_tag(absint($_POST['tag_id'] ?? 0));

        if ($tag && isset($_POST['title'], $_POST['cat_id'])) {
            wp_insert_post(wp_slash([
                'post_title' => urldecode(wp_unslash($_POST['title'])),
                'post_status' => 'publish',
                'tags_input' => $tag->name,
                'post_category' => [absint($_POST['cat_id'])],
            ]));
        }

        wp_die();
    }

    // AJAX: publish a post from the form of a category
    public static function post_new()
    {
        MclHelpers::check_ajax_permission();

        if (!isset($_POST['title'], $_POST['text'], $_POST['tag'], $_POST['cat_id'])) {
            wp_die();
        }

        $cat_id = absint($_POST['cat_id']);
        $title = urldecode(wp_unslash($_POST['title']));
        $tag = urldecode(wp_unslash($_POST['tag']));

        // Without tag the title is used, for serials without the number
        if (empty($tag)) {
            $tag = $title;

            if (MclHelpers::is_monitored_serial_category($cat_id)) {
                $title_exploded = explode(MclSettings::get_other_separator(), $title);
                $tag = str_replace(MclSettings::get_other_separator() . end($title_exploded), "", $title);
            }

            $tag = str_replace(", ", "--", $tag);
        }

        wp_insert_post(wp_slash([
            'post_title' => $title,
            'post_content' => urldecode(wp_unslash($_POST['text'])),
            'post_status' => 'publish',
            'tags_input' => $tag,
            'post_category' => [$cat_id],
        ]));

        wp_die();
    }

    public static function create_page()
    {
        MclHelpers::check_page_permission();

        $data = MclData::get_data();

        if (empty($data->categories)) {
            MclHelpers::nothing_here(__('Quick Post', 'media-consumption-log'));
            return;
        }

        $groups = [];

        foreach (['serial', 'recurring', 'non_serial'] as $type) {
            $groups[$type] = array_filter($data->categories, fn($category) => call_user_func(['MclHelpers', "is_monitored_{$type}_category"], $category->term_id));
        }

        $nav_html = self::navigation($groups);
        $recent_html = self::recently_published();
        $cats_html = "";

        foreach ($groups['serial'] as $category) {
            $cats_html .= self::form($category, false) . "<br />";

            if ($category->mcl_tags_count_ongoing > 0) {
                $cats_html .= self::ongoing_table($category, ['1%', '', ''], true, fn($tag) => self::serial_row($tag, $category));
            }
        }

        foreach ($groups['recurring'] as $category) {
            $cats_html .= self::form($category, true) . "<br />";

            if ($category->mcl_tags_count_ongoing > 0) {
                $cats_html .= self::ongoing_table($category, ['2%', '49%', '49%'], false, fn($tag) => self::recurring_row($tag, $category, $data->tags[$tag->tag_term_id]->tag_name));
            }
        }

        foreach ($groups['non_serial'] as $category) {
            $cats_html .= self::form($category, true);
        }
        ?>
        <div class="wrap">
            <h2>Media Consumption Log - <?php esc_html_e('Quick Post', 'media-consumption-log'); ?></h2><br />

            <table class="widefat">
                <colgroup>
                    <col width="1%">
                    <col width="99%">
                </colgroup>
                <thead>
                    <tr>
                        <th><strong><?php esc_html_e('Category', 'media-consumption-log'); ?></strong></th>
                        <th><strong><?php esc_html_e('Quick Navigation', 'media-consumption-log'); ?></strong></th>
                    </tr>
                </thead>
                <tbody>
                    <?php echo $nav_html; ?>
                </tbody>
            </table>

            <br />

            <table class="widefat">
                <thead>
                    <tr>
                        <th><strong><?php esc_html_e('Recently Published', 'media-consumption-log'); ?></strong></th>
                    </tr>
                </thead>
                <tbody>
                    <?php echo $recent_html; ?>
                </tbody>
            </table>

            <?php echo $cats_html; ?>

            <div id="mcl_loading"></div><div class="mcl_css_back_to_top">^</div>
        </div>
        <?php
    }

    // Rows of the navigation alternate, starting with "alternate" when there are serials
    private static function navigation($groups)
    {
        $alternate = !empty($groups['serial']);
        $row = function ($cells) use (&$alternate) {
            $html = "\n  <tr" . ($alternate ? " class=\"alternate\"" : "") . ">{$cells}</tr>";
            $alternate = !$alternate;

            return $html;
        };
        $html = "";

        foreach (['serial' => __('Serials', 'media-consumption-log'), 'recurring' => __('Recurring', 'media-consumption-log')] as $type => $title) {
            if (!empty($groups[$type])) {
                $html .= $row("<th colspan=\"2\"><strong>" . esc_html($title) . "</strong></th>");
            }

            foreach ($groups[$type] as $category) {
                $html .= $row("<th nowrap valign=\"top\"><a href=\"#mediastatus-" . esc_attr($category->slug) . "\">" . esc_html($category->name) . "</a></th>"
                        . "<td>" . ($category->mcl_tags_count_ongoing == 0 ? "-" : MclHelpers::letter_nav($category->mcl_tags_ongoing, "mediastatus-{$category->slug}-", " ❘ ")) . "</td>");
            }
        }

        if (MclSettings::get_monitored_categories_non_serials()) {
            $links = array_map(fn($category) => "<a href=\"#mediastatus-" . esc_attr($category->slug) . "\">" . esc_html($category->name) . "</a>", $groups['non_serial']);

            $html .= $row("<th colspan=\"2\"><strong>" . esc_html__('Non serials', 'media-consumption-log') . "</strong></th>")
                    . $row("<td colspan=\"2\">" . implode(" ❘ ", $links) . "</td>");
        }

        return $html;
    }

    // The last five posts
    private static function recently_published()
    {
        $html = "";

        foreach (get_posts(['numberposts' => 5, 'post_type' => 'post', 'orderby' => 'date', 'order' => 'DESC']) as $i => $post) {
            $html .= "\n  <tr" . ($i % 2 ? "" : " class=\"alternate\"") . "><td><a href=\"" . esc_url(get_permalink($post)) . "\">" . esc_html($post->post_title) . "</a> (<a href=\"" . esc_url(get_edit_post_link($post->ID)) . "\">" . esc_html__('Edit', 'media-consumption-log') . "</a>)</td></tr>";
        }

        return $html;
    }

    // Buttons for the next posts and the last post without the serial name
    private static function serial_row($tag, $category)
    {
        $last_post_data = MclHelpers::parse_last_post_title($tag->post_title);
        $separator = MclSettings::get_other_separator();
        $separator_position = strrpos($tag->post_title, $separator);
        $name = $separator_position !== false ? substr($tag->post_title, 0, $separator_position) : $tag->post_title;
        $post_title_short = str_replace($name . $separator . $last_post_data[1] . ' ', '', $tag->post_title);

        return "<td>" . self::build_next_post_titles($tag, $category) . "</td>"
                . "<td>" . self::last_post_link($tag, $post_title_short) . " (" . self::post_date_time($tag) . ")</td>";
    }

    // Link to a new post with the same title and the last post
    private static function recurring_row($tag, $category, $title)
    {
        return "<td><a href=\"" . esc_url("post-new.php?post_title=" . urlencode($title) . "&tag={$tag->tag_term_id}&category={$category->term_id}") . "\">" . esc_html($title) . "</a></td>"
                . "<td>" . self::last_post_link($tag, $tag->post_title) . "<br>" . self::post_date_time($tag) . "</td>";
    }

    private static function last_post_link($tag, $text)
    {
        return "<a href=\"" . esc_url($tag->post_link) . "\" title=\"" . esc_attr($tag->post_title) . "\">" . esc_html($text) . "</a> (<a href=\"" . esc_url($tag->post_link_edit) . "\">" . esc_html__('Edit', 'media-consumption-log') . "</a>)";
    }

    private static function post_date_time($tag)
    {
        $date = DateTime::createFromFormat("Y-m-d H:i:s", $tag->post_date);

        return esc_html($date->format(MclSettings::get_statistics_daily_date_format()) . ", " . $date->format(get_option('time_format')));
    }

    // Form for a new post, serials get the tag from the title
    private static function form($category, $with_tag_input)
    {
        $id = (int) $category->term_id;
        $row = fn($label, $field) => "\n  <tr>\n    <th scope=\"row\">" . esc_html($label) . "</th>\n    <td>{$field}</td>\n  </tr>";

        return "\n\n<div class=\"anchor\" id=\"mediastatus-" . esc_attr($category->slug) . "\"></div><h3>" . esc_html($category->name) . "</h3><hr />"
                . "\n<table class=\"form-table\">"
                . $row(__('Title', 'media-consumption-log') . " *", "<input type=\"text\" id=\"{$id}-titel\" style=\"width:100%;\" />")
                . $row(__('Text', 'media-consumption-log'), "<textarea id=\"{$id}-text\" rows=\"4\" style=\"width:100%;\"></textarea>")
                . ($with_tag_input ? $row(__('Tag', 'media-consumption-log'), "<input type=\"text\" id=\"{$id}-tag\" style=\"width:100%;\" />") : "")
                . "\n</table>"
                . ($with_tag_input ? "" : "\n<input type=\"hidden\" id=\"{$id}-tag\" value=\"\">")
                . "\n<div align=\"right\"><input id=\"{$id}\" class=\"mcl_quick_post_new_entry button-primary button-large\" value=\"" . esc_attr__('Publish', 'media-consumption-log') . "\" type=\"submit\"></div>";
    }

    // Running tags of a category sorted by letter, $cells returns the "Next Post" and "Last Post" cells
    private static function ongoing_table($category, $widths, $alternate, $cells)
    {
        $html = "\n<div>" . MclHelpers::letter_nav($category->mcl_tags_ongoing, "mediastatus-{$category->slug}-", " ❘ ") . "</div><br />"
                . "\n<table class=\"widefat\">"
                . "\n  <colgroup>";

        foreach ($widths as $width) {
            $html .= $width ? "<col width=\"{$width}\">" : "<col />";
        }

        $html .= "</colgroup>"
                . "\n  <thead><tr><th></th><th><strong>" . esc_html__('Next Post', 'media-consumption-log') . "</strong></th><th><strong>" . esc_html__('Last Post', 'media-consumption-log') . "</strong></th></tr></thead>"
                . "\n  <tbody>";

        foreach ($category->mcl_tags_ongoing as $letter => $tags) {
            foreach (array_values($tags) as $i => $tag) {
                $html .= "\n    <tr" . ($alternate ? " class=\"alternate\"" : "") . ">"
                        . "<th nowrap valign=\"top\">" . ($i == 0 ? "<div class=\"anchor\" id=\"mediastatus-" . esc_attr($category->slug . "-" . strtolower($letter)) . "\"></div><div>" . esc_html($letter) . "</div>" : "") . "</th>"
                        . call_user_func($cells, $tag)
                        . "</tr>";

                $alternate = !$alternate;
            }
        }

        return $html . "\n  </tbody>\n</table>";
    }

    // Links for the next posts, e.g. "Name - Chapter 13 | 13 and 14 | 13 to X"
    private static function build_next_post_titles($tag, $category)
    {
        $last_post_data = MclHelpers::parse_last_post_title($tag->post_title);
        $title_text = count($last_post_data) == 3 ? $last_post_data[0] . $last_post_data[1] : rtrim($last_post_data[0]);
        $last_number = end($last_post_data);
        $and = MclSettings::get_other_and();
        $to = MclSettings::get_other_to();

        preg_match_all("/[a-zA-Z]+/", $last_number, $prefixes);
        preg_match_all("/\d+\.\d+|\d+/", $last_number, $numbers);
        $prefixes = $prefixes[0];
        $numbers = $numbers[0];

        // Numbers with prefixes like "S01E05": increase each number, the following numbers start with 1
        if (count($prefixes) == count($numbers) && count($prefixes) > 1) {
            $links = [];

            for ($i = count($numbers) - 1; $i >= 0; $i--) {
                $number = '';

                foreach ($numbers as $j => $value) {
                    $number .= $prefixes[$j] . str_pad($i == $j ? $value + 1 : ($i < $j ? 1 : $value), strlen($value), '0', STR_PAD_LEFT);
                }

                $links[] = self::next_post_links($tag, $category, $title_text, $number, $number . $and . self::increment_last_number($number), $number . $to . preg_replace('/\d+$/', '', $number), "X");
            }

            return $title_text . " " . implode(" ❚ ", $links);
        }

        $next = intval($last_number) + 1;

        // Last number is a decimal like "12.5"
        if (floatval($last_number) - floor(floatval($last_number)) != 0) {
            return $title_text . " " . self::next_post_links($tag, $category, $title_text, $next, $next . $and . ($next + 0.5), $next . $to, " X");
        }

        $next_half = intval($last_number) + 0.5;

        return $title_text . " " . self::next_post_links($tag, $category, $title_text, $next, $next . $and . ($next + 1), $next . $to, " X")
                . " ❚ " . self::next_post_links($tag, $category, $title_text, $next_half, $next_half . $and . ($next_half + 0.5), $next_half . $to, " X");
    }

    // Quick post links for the next number and the next two numbers, the "to" link opens the editor
    private static function next_post_links($tag, $category, $title_text, $next, $next_and, $next_to, $to_suffix)
    {
        $quick_post_link = fn($number) => "<a class=\"mcl_css_quick_post\" headline=\"" . esc_attr(urlencode($title_text . ' ' . $number)) . "\" tag-id=\"{$tag->tag_term_id}\" cat-id=\"{$category->term_id}\" set-to=\"0\"><strong>" . esc_html($number) . "</strong></a>";

        return $quick_post_link($next) . " ❘ " . $quick_post_link($next_and) . " ❘ "
                . "<a href=\"" . esc_url("post-new.php?post_title=" . urlencode($title_text . ' ' . $next_to) . "&tag={$tag->tag_term_id}&category={$category->term_id}") . "\"><strong>" . esc_html($next_to . $to_suffix) . "</strong></a>";
    }

    // "S01E09" => "S01E10", leading zeros are kept (Qwen 3 235B A22B 2507)
    private static function increment_last_number($input)
    {
        return preg_replace_callback('/([a-zA-Z])(\d+)$/', fn($matches) => $matches[1] . str_pad((int) $matches[2] + 1, strlen($matches[2]), '0', STR_PAD_LEFT), $input);
    }
}
