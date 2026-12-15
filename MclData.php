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

/**
 * Statistics and lists of all pages, built from the posts and saved in the option mcl_data (not autoloaded).
 * Rebuilt after every change of a post, after a plugin update and once a day for the statistics.
 *
 * Structure of the data (all objects are stdClass, IDs are strings like WordPress returns them):
 *
 * $data
 * ├── plugin_version        string   Version which built the data, e.g. "3.1.3"
 * ├── creation_date         string   "Y-m-d", day of the build
 * ├── first_post_date       DateTime Day of the first post (only set when there are posts)
 * ├── number_of_days        int      Days from the first post to today, both included
 * │
 * ├── cat_serial_ongoing    bool     A serial category has running serials
 * ├── cat_serial_complete   bool     A serial category has complete serials
 * ├── cat_serial_abandoned  bool     A serial category has abandoned serials
 * ├── cat_recurring         bool     A recurring category has entries
 * ├── cat_non_serial        bool     A non serial category has entries
 * │
 * ├── categories            object[] Monitored categories, in the order of the settings
 * │   ├── term_id, name, slug
 * │   ├── mcl_tags_ongoing      Latest post per tag, grouped by first letter ("A".."Z", "#"),
 * │   ├── mcl_tags_complete     letters and tags sorted by name:
 * │   ├── mcl_tags_abandoned    ["A" => [entry, ...], ...]
 * │   │   └── entry: tag_term_id, post_title, post_date ("Y-m-d H:i:s"), post_link,
 * │   │              post_link_edit (only in mcl_tags_ongoing, for Quick Post)
 * │   ├── mcl_tags_count_ongoing, mcl_tags_count_complete, mcl_tags_count_abandoned, mcl_tags_count   int
 * │   └── Consumption (sum of mcl_number) per time unit, missing units are 0:
 * │       ├── mcl_hourly_data   [0 => 22, ..., 23 => 5]                    all hours, oldest first
 * │       ├── mcl_daily_data    ["2026-12-09" => 3, "2026-12-08" => 0, ...] newest first, setting "daily count"
 * │       ├── mcl_monthly_data  ["2026-12" => 40, ...]                     newest first, setting "monthly count"
 * │       └── mcl_yearly_data   [2026 => 812, ...]                         newest first, setting "yearly count"
 * │
 * ├── tags                  object[] All tags with posts, key is the tag ID, sorted by mcl_total (highest first)
 * │   ├── tag_term_id, tag_slug, tag_name (with "," instead of "--"), tag_link
 * │   ├── cats              string[] IDs of the categories the tag has posts in
 * │   ├── mcl_total         int      Sum of mcl_number of all posts
 * │   └── mcl_total_in_cats int[]    Sum of mcl_number per category ID
 * ├── most_consumed         object[] The first entries of tags (setting "most consumed count")
 * │
 * ├── total_consumption     int[]    Sum of mcl_number per category ID
 * ├── tags_count_ongoing, tags_count_complete, tags_count_abandoned, tags_count_total   int   Sums over all categories
 * ├── average_consumption_development   array[]  Rows for the chart, oldest day first:
 * │                                       ["Date", category names..., "Total"],
 * │                                       ["24.05.2014", "0.00", ..., "51.00"], ...
 * └── milestones            object[] Every 2500 mcl_number, every year and every 2500 posts, oldest first
 *     └── post_date, post_title, post_link, milestone (HTML, e.g. "2500<br />3 years")
 *
 * The latest post of a tag is the post with the highest number in the title (MclTitle::is_newer),
 * not the newest post. Posts without tag only count for the consumption, graphs and milestones.
 */
class MclData
{

    // Measurements of the last build in this request (MclData::get_last_build)
    private static $last_build = [];

    const OPTION_NAME = 'mcl_data';

    /**
     * Saved data, rebuilt when missing or built by another plugin version.
     *
     * @return object See the structure above
     */
    public static function get_data()
    {
        $data = get_option(self::OPTION_NAME);

        // Rebuild after an update of the plugin
        if ($data === false || $data->plugin_version != MCL_VERSION) {
            return self::update_data();
        }

        return $data;
    }

    /**
     * Like get_data(), but rebuilt when it was not built today (the statistics count the days).
     *
     * @return object See the structure above
     */
    public static function get_data_up_to_date()
    {
        $data = self::get_data();

        if ($data->creation_date != current_time('Y-m-d')) {
            return self::update_data();
        }

        return $data;
    }

    /**
     * Builds and saves the data.
     *
     * @return object See the structure above
     */
    public static function update_data()
    {
        $start = microtime(true);
        $data = self::build_data();
        $built = microtime(true);

        // Not autoloaded, the data is only needed on the plugin pages
        update_option(self::OPTION_NAME, $data, false);

        self::$last_build += [
            'build_seconds' => $built - $start,
            'save_seconds' => microtime(true) - $built,
            'size' => strlen(serialize($data)),
        ];

        return $data;
    }

    /**
     * Measurements of the last build in this request, for "Rebuild data" in the settings
     *
     * @return array query_seconds, rows (from the database), build_seconds (with the query), save_seconds, size (bytes)
     */
    public static function get_last_build()
    {
        return self::$last_build;
    }

    /**
     * All published posts of the monitored categories with mcl_number, category, tag and status of the tag in the
     * category. One row per post (a post has one category and one tag), sorted by date. Only the columns needed for
     * the statistics and get_permalink() are selected.
     */
    private static function get_posts_with_data($categories)
    {
        global $wpdb;

        $cat_ids = implode(',', array_map(fn($category) => (int) $category->term_id, $categories));

        return $wpdb->get_results("
            SELECT p.ID,
                   p.post_author,
                   p.post_date,
                   p.post_title,
                   p.post_status,
                   p.post_name,
                   p.post_parent,
                   p.post_type,
                   pm.meta_value AS post_mcl,
                   cat_tt.term_id AS cat_id,
                   tag.term_id AS tag_term_id,
                   tag.name AS tag_name,
                   tag.slug AS tag_slug,
                   tag_tt.term_taxonomy_id AS tag_term_taxonomy_id,
                   IFNULL(mcl_status.status, 0) AS tag_in_cat_status
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm
                    ON pm.post_id = p.ID
                   AND pm.meta_key = '" . MclNumber::META_KEY . "'
            INNER JOIN {$wpdb->term_relationships} cat_tr
                    ON cat_tr.object_id = p.ID
            INNER JOIN {$wpdb->term_taxonomy} cat_tt
                    ON cat_tt.term_taxonomy_id = cat_tr.term_taxonomy_id
                   AND cat_tt.taxonomy = 'category'
                   AND cat_tt.term_id IN ({$cat_ids})
            LEFT JOIN ({$wpdb->term_relationships} tag_tr
                       INNER JOIN {$wpdb->term_taxonomy} tag_tt
                               ON tag_tt.term_taxonomy_id = tag_tr.term_taxonomy_id
                              AND tag_tt.taxonomy = 'post_tag'
                       INNER JOIN {$wpdb->terms} tag
                               ON tag.term_id = tag_tt.term_id)
                   ON tag_tr.object_id = p.ID
            LEFT JOIN {$wpdb->prefix}" . MclSerialsStatus::TABLE . " mcl_status
                   ON mcl_status.tag_id = tag.term_id
                  AND mcl_status.cat_id = cat_tt.term_id
            WHERE p.post_type = 'post'
              AND p.post_status = 'publish'
            ORDER BY p.post_date ASC, p.ID ASC
        ");
    }

    /**
     * @return object See the structure above, without posts only the first fields until cat_non_serial
     */
    public static function build_data()
    {
        $data = (object) [
                    'plugin_version' => MCL_VERSION,
                    'creation_date' => current_time('Y-m-d'),
                    'categories' => MclSettings::get_all_monitored_categories(),
                    'cat_serial_ongoing' => false,
                    'cat_serial_complete' => false,
                    'cat_serial_abandoned' => false,
                    'cat_recurring' => false,
                    'cat_non_serial' => false,
        ];

        $start = microtime(true);
        $posts = empty($data->categories) ? [] : self::get_posts_with_data($data->categories);
        self::$last_build = ['query_seconds' => microtime(true) - $start, 'rows' => count($posts)];

        if (empty($posts)) {
            return $data;
        }

        $data->first_post_date = new DateTime(substr($posts[0]->post_date, 0, 10));
        $data->number_of_days = (new DateTime($data->creation_date))->diff($data->first_post_date)->format("%a") + 1;
        // mcl_number sum per category
        $data->total_consumption = [];
        // All tags with mcl_number sum (mcl_total, mcl_total_in_cats) and their categories (cats)
        $data->tags = [];
        // Latest post per category, status, first letter and tag
        $status = [];
        // mcl_number sums per graph, category and hour, month, year or day
        $graphs = ['hourly' => [], 'monthly' => [], 'yearly' => [], 'daily' => []];

        foreach ($posts as $post) {
            // A missing or invalid mcl_number ("", "1.5", "-1", text) counts as 1, 0 stays 0: the post is only shown
            // in the status (consumed before the log started), not in the statistics
            if (!ctype_digit(trim((string) $post->post_mcl))) {
                $post->post_mcl = 1;
            }

            self::add($data->total_consumption, $post->cat_id, $post->post_mcl);

            // Posts without tag only count for the totals, graphs and milestones
            if ($post->tag_term_id !== null) {
                self::add_post_to_tags($data->tags, $post);
                self::add_post_to_status($status, $post);
            }

            self::add_post_to_graphs($graphs, $post);
        }

        $data->milestones = self::get_milestones($posts);

        unset($posts, $post);

        self::sort_status($status);

        $graph_settings = self::get_graph_settings($data);
        $all_days = [];

        $data->tags_count_ongoing = 0;
        $data->tags_count_complete = 0;
        $data->tags_count_abandoned = 0;
        $data->tags_count_total = 0;

        foreach ($data->categories as &$category) {
            $category = self::build_category($category, $status[$category->term_id] ?? [], $graphs, $graph_settings);
            self::add_category_counts($data, $category);

            // All days since the first post, oldest first, for the average consumption development
            $all_days[$category->term_id] = self::graph_data($graphs['daily'][$category->term_id] ?? [], $graph_settings['daily'][0], 0, false);
        }

        unset($category);

        $data->average_consumption_development = self::get_average_consumption_development($data, $all_days);

        // Most consumed tags
        uasort($data->tags, fn($a, $b) => $b->mcl_total <=> $a->mcl_total);

        $data->most_consumed = array_slice($data->tags, 0, MclSettings::get_statistics_most_consumed_count(), true);

        return $data;
    }

    // Sums of the tag, the first post creates the tag with its link
    private static function add_post_to_tags(&$tags, $post)
    {
        $tag_id = $post->tag_term_id;
        $cat_id = $post->cat_id;
        $mcl = $post->post_mcl;

        if (isset($tags[$tag_id])) {
            $tag = $tags[$tag_id];
            $tag->mcl_total += $mcl;

            if (!isset($tag->mcl_total_in_cats[$cat_id])) {
                $tag->cats[] = $cat_id;
            }

            self::add($tag->mcl_total_in_cats, $cat_id, $mcl);
            return;
        }

        // Term with the fields get_tag_link() needs, so no query is necessary
        $term = (object) ['term_id' => $tag_id, 'name' => $post->tag_name, 'slug' => $post->tag_slug, 'term_taxonomy_id' => $post->tag_term_taxonomy_id, 'taxonomy' => 'post_tag'];

        $tags[$tag_id] = (object) [
                    'tag_term_id' => $tag_id,
                    'tag_slug' => $post->tag_slug,
                    'tag_name' => MclCommaInTags::replace($post->tag_name),
                    'tag_link' => get_tag_link($term),
                    'cats' => [$cat_id],
                    'mcl_total' => $mcl,
                    'mcl_total_in_cats' => [$cat_id => $mcl],
        ];
    }

    // Latest post per category, status, first letter and tag (the post with the highest number in the title)
    private static function add_post_to_status(&$status, $post)
    {
        $first_char = substr($post->tag_name, 0, 1);
        $letter = preg_match('/^[a-z]/i', $first_char) ? strtoupper($first_char) : '#';
        $latest = $status[$post->cat_id][$post->tag_in_cat_status][$letter][$post->tag_term_id] ?? null;

        if ($latest === null || MclTitle::is_newer($post->post_title, $latest->post_title)) {
            $status[$post->cat_id][$post->tag_in_cat_status][$letter][$post->tag_term_id] = $post;
        }
    }

    // post_date has the format "Y-m-d H:i:s"
    private static function add_post_to_graphs(&$graphs, $post)
    {
        self::add($graphs['hourly'][$post->cat_id], (int) substr($post->post_date, 11, 2), $post->post_mcl);
        self::add($graphs['monthly'][$post->cat_id], substr($post->post_date, 0, 7), $post->post_mcl);
        self::add($graphs['yearly'][$post->cat_id], substr($post->post_date, 0, 4), $post->post_mcl);
        self::add($graphs['daily'][$post->cat_id], substr($post->post_date, 0, 10), $post->post_mcl);
    }

    // Every 2500 mcl_number, every year since the first post and every 2500 posts
    private static function get_milestones($posts)
    {
        $milestones = [];
        $mcl_count = 0;
        $next_mcl_milestone = 0;
        $next_post_milestone = 0;
        $years = 1;
        $next_year = new DateTime($posts[0]->post_date);
        $next_year->modify("+1 years");

        foreach ($posts as $i => $post) {
            $post_count = $i + 1;
            $mcl_count += $post->post_mcl;
            $milestone = [];
            // Posts with mcl_number 0 at the start do not reach the first milestone
            $mcl_milestone = $mcl_count > 0 && $next_mcl_milestone <= $mcl_count;

            if ($mcl_milestone) {
                $milestone[] = $next_mcl_milestone == 0 ? 1 : $next_mcl_milestone;
                $next_mcl_milestone += 2500;
            }

            // post_date has the format "Y-m-d H:i:s", so a string compare is enough
            if ($post->post_date >= $next_year->format('Y-m-d H:i:s')) {
                $milestone[] = sprintf(_n('%s year', '%s years', $years, 'media-consumption-log'), $years);
                $years++;
                $next_year->modify("+1 years");
            }

            if ($next_post_milestone <= $post_count) {
                $milestone[] = sprintf(_n('%s post', '%s posts', $post_count, 'media-consumption-log'), $post_count);
                $next_post_milestone += 2500;
            }

            if (empty($milestone)) {
                continue;
            }

            // Without mcl_number milestone the current count is added
            if (!$mcl_milestone) {
                $milestone[] = "(" . $mcl_count . ")";
            }

            $milestones[] = (object) [
                        'post_date' => $post->post_date,
                        'post_title' => $post->post_title,
                        'post_link' => get_permalink($post),
                        'milestone' => implode("<br />", $milestone),
            ];
        }

        return $milestones;
    }

    // Sort by status, letters and tag names
    private static function sort_status(&$status)
    {
        foreach ($status as &$category_status) {
            ksort($category_status, SORT_NATURAL);

            foreach ($category_status as &$letters) {
                ksort($letters, SORT_NATURAL);

                foreach ($letters as &$tags) {
                    usort($tags, fn($a, $b) => strcmp($a->tag_name, $b->tag_name));
                }
            }
        }
    }

    // Per graph: dates (or hours), number of shown entries (0 = all) and newest first
    private static function get_graph_settings($data)
    {
        $yearly_count = MclSettings::get_statistics_yearly_count();
        $monthly_count = MclSettings::get_statistics_monthly_count();
        $creation_year = current_time('Y');
        $creation_month = current_time('Y-m');
        $first_year = $yearly_count != 0 ? date('Y', strtotime($creation_year . " -" . ($yearly_count - 1) . " year")) : $data->first_post_date->format('Y');
        $first_month = $monthly_count != 0 ? date('Y-m', strtotime($creation_month . " -" . ($monthly_count - 1) . " month")) : $data->first_post_date->format('Y-m');

        return [
            'hourly' => [range(0, 23), 0, false],
            'monthly' => [self::dates_back($creation_month, $first_month, 'month', 'Y-m'), $monthly_count, true],
            'yearly' => [self::dates_back($creation_year, $first_year, 'year', 'Y'), $yearly_count, true],
            'daily' => [self::dates_back($data->creation_date, $data->first_post_date->format('Y-m-d'), 'day', 'Y-m-d'), MclSettings::get_statistics_daily_count(), true],
        ];
    }

    // Category with its serials sorted by status and letter, counts and graph data
    private static function build_category($category, $category_status, $graphs, $graph_settings)
    {
        $id = $category->term_id;
        $category = (object) ['term_id' => $id, 'name' => $category->name, 'slug' => $category->slug];

        // Edit links are only needed for running serials (Quick Post)
        $category->mcl_tags_ongoing = self::reduce_status_entries($category_status[MclSerialsStatus::RUNNING] ?? [], true);
        $category->mcl_tags_complete = self::reduce_status_entries($category_status[MclSerialsStatus::COMPLETE] ?? [], false);
        $category->mcl_tags_abandoned = self::reduce_status_entries($category_status[MclSerialsStatus::ABANDONED] ?? [], false);
        $category->mcl_tags_count_ongoing = array_sum(array_map('count', $category->mcl_tags_ongoing));
        $category->mcl_tags_count_complete = array_sum(array_map('count', $category->mcl_tags_complete));
        $category->mcl_tags_count_abandoned = array_sum(array_map('count', $category->mcl_tags_abandoned));
        $category->mcl_tags_count = $category->mcl_tags_count_ongoing + $category->mcl_tags_count_complete + $category->mcl_tags_count_abandoned;

        foreach ($graph_settings as $graph => [$keys, $count, $newest_first]) {
            $category->{"mcl_{$graph}_data"} = self::graph_data($graphs[$graph][$id] ?? [], $keys, $count, $newest_first);
        }

        return $category;
    }

    // Totals over all categories and which kinds of categories have serials
    private static function add_category_counts($data, $category)
    {
        $data->tags_count_ongoing += $category->mcl_tags_count_ongoing;
        $data->tags_count_complete += $category->mcl_tags_count_complete;
        $data->tags_count_abandoned += $category->mcl_tags_count_abandoned;
        $data->tags_count_total += $category->mcl_tags_count;

        $serial = MclHelpers::is_monitored_serial_category($category->term_id);
        $data->cat_serial_ongoing = $data->cat_serial_ongoing || ($serial && $category->mcl_tags_count_ongoing > 0);
        $data->cat_serial_complete = $data->cat_serial_complete || ($serial && $category->mcl_tags_count_complete > 0);
        $data->cat_serial_abandoned = $data->cat_serial_abandoned || ($serial && $category->mcl_tags_count_abandoned > 0);
        $data->cat_recurring = $data->cat_recurring || (MclHelpers::is_monitored_recurring_category($category->term_id) && $category->mcl_tags_count_ongoing > 0);
        $data->cat_non_serial = $data->cat_non_serial || (MclHelpers::is_monitored_non_serial_category($category->term_id) && $category->mcl_tags_count_ongoing > 0);
    }

    private static function add(&$array, $key, $value)
    {
        if (isset($array[$key])) {
            $array[$key] += $value;
        } else {
            $array[$key] = $value;
        }
    }

    // Only keep the fields of the latest post of a tag, which are used by the pages
    private static function reduce_status_entries($letters, $with_edit_link)
    {
        foreach ($letters as &$tags) {
            foreach ($tags as &$tag) {
                $entry = (object) ['tag_term_id' => $tag->tag_term_id, 'post_title' => $tag->post_title, 'post_date' => $tag->post_date, 'post_link' => get_permalink($tag)];

                if ($with_edit_link) {
                    $entry->post_link_edit = get_admin_url() . "post.php?post=" . $tag->ID . "&action=edit";
                }

                $tag = $entry;
            }
        }

        return $letters;
    }

    // Dates from $start back to $end: ("2026-12", "2026-10", "month", "Y-m") => array("2026-12", "2026-11", "2026-10")
    private static function dates_back($start, $end, $unit, $format)
    {
        $dates = [];
        $i = 0;

        do {
            $date = date($format, strtotime("{$start} -" . $i++ . " {$unit}"));
            $dates[] = $date;
        } while ($date != $end);

        return $dates;
    }

    // Missing keys get 0, sorted and only the last $count entries (0 = all)
    private static function graph_data($values, $keys, $count, $newest_first = true)
    {
        $values += array_fill_keys($keys, 0);
        ksort($values);

        if ($count != 0) {
            $values = array_slice($values, -$count, $count, true);
        }

        if ($newest_first) {
            krsort($values);
        }

        return $values;
    }

    // Average consumption per day since the first post, for every category and in total
    private static function get_average_consumption_development($data, $all_days)
    {
        $date_format = MclSettings::get_statistics_daily_date_format();
        $acd = [array_merge(["Date"], wp_list_pluck($data->categories, 'name'), [__('Total', 'media-consumption-log')])];

        foreach (array_keys(reset($all_days)) as $day) {
            $acd[] = [DateTime::createFromFormat('Y-m-d', $day)->format($date_format)];
        }

        $sum = array_fill(0, $data->number_of_days, 0);

        foreach ($data->categories as $category) {
            $cat_sum = 0;
            $i = 0;

            foreach ($all_days[$category->term_id] as $day) {
                $cat_sum += $day;
                $sum[$i] += $cat_sum;
                $acd[$i + 1][] = number_format($cat_sum / ($i + 1), 2);
                $i++;
            }
        }

        foreach ($sum as $i => $value) {
            $acd[$i + 1][] = number_format($value / ($i + 1), 2);
        }

        return $acd;
    }
}
