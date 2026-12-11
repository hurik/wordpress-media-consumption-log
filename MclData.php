<?php

/*
  Copyright (C) 2014-2025 Andreas Giemza <andreas@giemza.net>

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

class MclData
{

    const option_name = 'mcl_data';

    public static function get_data()
    {
        $data = get_option(self::option_name);

        // Check if plugin was updated, when yes update data
        if ($data === false || $data->plugin_version != PLUGIN_VERSION) {
            return self::update_data();
        }

        return $data;
    }

    public static function get_data_up_to_date()
    {
        $data = self::get_data();

        // Check if mcl_data is up to date
        if ($data->creation_date != current_time('Y-m-d')) {
            return self::update_data();
        }

        return $data;
    }

    public static function update_data()
    {
        $data = self::build_data();

        // Check if option already exists
        if (get_option(self::option_name) !== false) {
            update_option(self::option_name, $data);
        } else {
            add_option(self::option_name, $data, null, 'no');
        }

        return $data;
    }

    /**
     * Get all published posts of the monitored categories with mcl_number,
     * category, tag and status of the tag in the category.
     *
     * One row per post (a post has one category and one tag), sorted by date.
     * Only the columns needed for the statistics and get_permalink() are selected.
     */
    private static function get_posts_with_data($categories)
    {
        global $wpdb;

        $cat_ids = implode(',', array_map(function ($category) {
                    return (int) $category->term_id;
                }, $categories));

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
                   AND pm.meta_key = 'mcl_number'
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
            LEFT JOIN {$wpdb->prefix}mcl_status mcl_status
                   ON mcl_status.tag_id = tag.term_id
                  AND mcl_status.cat_id = cat_tt.term_id
            WHERE p.post_type = 'post'
              AND p.post_status = 'publish'
            ORDER BY p.post_date ASC, p.ID ASC
        ");
    }

    /**
     * Last number in a post title ("Name - S01E05" => "0105", "Name - 12" => "12")
     */
    private static function get_number_from_title($title)
    {
        $title_exploded = explode(" ", trim($title));
        $number = end($title_exploded);

        if (!is_numeric($number) && preg_match('/[SEVCP]/', $number)) {
            $number = preg_replace('/[SEVCP]/', '', $number);
        }

        return $number;
    }

    /**
     * Only keep the fields of the latest post of a tag, which are used by the pages
     */
    private static function reduce_status_entries($letters, $with_links)
    {
        foreach ($letters as &$letter) {
            foreach ($letter as &$entry) {
                $small_entry = new stdClass();
                $small_entry->tag_term_id = $entry->tag_term_id;
                $small_entry->post_title = $entry->post_title;
                $small_entry->post_date = $entry->post_date;

                if ($with_links) {
                    $small_entry->post_link = get_permalink($entry);
                    $small_entry->post_link_edit = get_admin_url() . "post.php?post=" . $entry->ID . "&action=edit";
                }

                $entry = $small_entry;
            }
        }

        return $letters;
    }

    public static function build_data()
    {
        // Create the data field
        $data = new stdClass;

        // Save the plugin version
        $data->plugin_version = PLUGIN_VERSION;

        // Save the creation date of data for get_data_up_to_date()
        $data->creation_date = current_time('Y-m-d');
        $creation_month = current_time('Y-m');
        $creation_year = current_time('Y');

        // Get the categories
        $data->categories = MclSettings::get_all_monitored_categories();

        $data->cat_serial_ongoing = false;
        $data->cat_serial_complete = false;
        $data->cat_serial_abandoned = false;
        $data->cat_recurring = false;
        $data->cat_non_serial = false;

        if (empty($data->categories)) {
            return $data;
        }

        // Get all posts of the monitored categories with category, tag, mcl_number and tag status
        $posts = self::get_posts_with_data($data->categories);

        if (empty($posts)) {
            return $data;
        }

        // Get first post date (with mcl number)
        $data->first_post_date = new DateTime(substr($posts[0]->post_date, 0, 10));

        // Get the number of days since first post
        $data->number_of_days = (new DateTime($data->creation_date))->diff($data->first_post_date)->format("%a") + 1;

        // mcl_number count of categories
        $data->total_consumption = array();

        // List of all tags, with mcl_number count (mcl_total) and categories in which they are used (cats)
        $data->tags = array();

        $data->milestones = array();
        $status = array();
        $hourly_consumption = array();
        $monthly_consumption = array();
        $yearly_consumption = array();
        $daily_consumption = array();

        // Variables for milestones
        $current_mcl_count = 0;
        $current_post_count = 0;
        $milestone = 0;
        $milestone_post = 0;
        $milestone_year_int = 1;
        $milestone_year = new DateTime($posts[0]->post_date);
        $milestone_year->modify("+1 years");
        $milestone_year_string = $milestone_year->format('Y-m-d H:i:s');

        foreach ($posts as $post) {
            $cat_id = $post->cat_id;
            $tag_id = $post->tag_term_id;

            // When post_mcl exists, but it is empty, set it to to prevent errors
            if (empty($post->post_mcl)) {
                $post->post_mcl = 1;
            }

            $mcl = $post->post_mcl;

            // Count mcl_number of categories
            if (isset($data->total_consumption[$cat_id])) {
                $data->total_consumption[$cat_id] += $mcl;
            } else {
                $data->total_consumption[$cat_id] = $mcl;
            }

            // Posts without tag only count for the totals, graphs and milestones
            if ($tag_id !== null) {
                // Get tags, mcl_number of tag and cats in which they are used
                if (isset($data->tags[$tag_id])) {
                    $tag = $data->tags[$tag_id];
                    $tag->mcl_total += $mcl;

                    if (isset($tag->mcl_total_in_cats[$cat_id])) {
                        $tag->mcl_total_in_cats[$cat_id] += $mcl;
                    } else {
                        $tag->mcl_total_in_cats[$cat_id] = $mcl;
                        $tag->cats[] = $cat_id;
                    }
                } else {
                    // To get link without query
                    $term = new stdClass();
                    $term->term_id = $tag_id;
                    $term->name = $post->tag_name;
                    $term->slug = $post->tag_slug;
                    $term->term_taxonomy_id = $post->tag_term_taxonomy_id;
                    $term->taxonomy = 'post_tag';

                    $tag = new stdClass();
                    $tag->tag_term_id = $tag_id;
                    $tag->tag_slug = $post->tag_slug;
                    $tag->tag_name = MclCommaInTags::replace($post->tag_name);
                    $tag->tag_link = get_tag_link($term);
                    $tag->cats = array($cat_id);
                    $tag->mcl_total = $mcl;
                    $tag->mcl_total_in_cats = array($cat_id => $mcl);

                    $data->tags[$tag_id] = $tag;
                }

                // Sort tags by category, status and letter (keep the post with the highest number)
                $first_char = substr($post->tag_name, 0, 1);
                $firstletter = preg_match('/^[a-z]/i', $first_char) ? strtoupper($first_char) : '#';
                $tag_status = $post->tag_in_cat_status;

                if (!isset($status[$cat_id][$tag_status][$firstletter][$tag_id])) {
                    $status[$cat_id][$tag_status][$firstletter][$tag_id] = $post;
                } else {
                    $old_number = self::get_number_from_title($status[$cat_id][$tag_status][$firstletter][$tag_id]->post_title);
                    $new_number = self::get_number_from_title($post->post_title);

                    if (!is_numeric($new_number) || !is_numeric($old_number) || $new_number >= $old_number) {
                        $status[$cat_id][$tag_status][$firstletter][$tag_id] = $post;
                    }
                }
            }

            // Get milestones
            $current_mcl_count += $mcl;
            $current_post_count++;

            $milstone_mcl_indicator = "";
            $milstone_date_indicator = "";
            $milstone_post_indicator = "";

            if ($milestone <= $current_mcl_count) {
                $milstone_mcl_indicator = ($milestone == 0 ? 1 : $milestone);
                $milestone += 2500;
            }

            // post_date has the format "Y-m-d H:i:s", so a string compare is enough
            if ($post->post_date >= $milestone_year_string) {
                $milstone_date_indicator = sprintf(_n('%s year', '%s years', $milestone_year_int, 'media-consumption-log'), $milestone_year_int);
                $milestone_year_int++;
                $milestone_year->modify("+1 years");
                $milestone_year_string = $milestone_year->format('Y-m-d H:i:s');
            }

            if ($milestone_post <= $current_post_count) {
                $milstone_post_indicator = sprintf(_n('%s post', '%s posts', $current_post_count, 'media-consumption-log'), $current_post_count);
                $milestone_post += 2500;
            }

            if (!empty($milstone_mcl_indicator) || !empty($milstone_date_indicator) || !empty($milstone_post_indicator)) {
                $milestone_entry = new stdClass();
                $milestone_entry->post_date = $post->post_date;
                $milestone_entry->post_title = $post->post_title;
                $milestone_entry->post_link = get_permalink($post);
                $milestone_entry->milestone = implode("<br />", array_filter(array($milstone_mcl_indicator, $milstone_date_indicator, $milstone_post_indicator)));

                if (empty($milstone_mcl_indicator)) {
                    $milestone_entry->milestone .= "<br />(" . $current_mcl_count . ")";
                }

                $data->milestones[] = $milestone_entry;
            }

            // Build graph data ("Y-m-d H:i:s" => hour, month, year, day)
            $hour = (int) substr($post->post_date, 11, 2);
            $month = substr($post->post_date, 0, 7);
            $year = substr($post->post_date, 0, 4);
            $day = substr($post->post_date, 0, 10);

            if (isset($hourly_consumption[$cat_id][$hour])) {
                $hourly_consumption[$cat_id][$hour] += $mcl;
            } else {
                $hourly_consumption[$cat_id][$hour] = $mcl;
            }

            if (isset($monthly_consumption[$cat_id][$month])) {
                $monthly_consumption[$cat_id][$month] += $mcl;
            } else {
                $monthly_consumption[$cat_id][$month] = $mcl;
            }

            if (isset($yearly_consumption[$cat_id][$year])) {
                $yearly_consumption[$cat_id][$year] += $mcl;
            } else {
                $yearly_consumption[$cat_id][$year] = $mcl;
            }

            if (isset($daily_consumption[$cat_id][$day])) {
                $daily_consumption[$cat_id][$day] += $mcl;
            } else {
                $daily_consumption[$cat_id][$day] = $mcl;
            }
        }

        // Free the rows, only the referenced ones in $status are kept
        unset($posts, $post);

        // Sort status array
        foreach ($status as &$category) {
            ksort($category, SORT_NATURAL);

            foreach ($category as &$stati) {
                ksort($stati, SORT_NATURAL);

                foreach ($stati as &$letter) {
                    usort($letter, function ($a, $b) {
                        return strcmp($a->tag_name, $b->tag_name);
                    });
                }
            }
        }

        unset($category, $stati, $letter);

        $data->tags_count_ongoing = 0;
        $data->tags_count_complete = 0;
        $data->tags_count_abandoned = 0;
        $data->tags_count_total = 0;

        $statistics_yearly_count = MclSettings::get_statistics_yearly_count();
        $statistics_monthly_count = MclSettings::get_statistics_monthly_count();
        $statistics_daily_count = MclSettings::get_statistics_daily_count();

        // Graphs variables
        // Yearly
        if ($statistics_yearly_count != 0) {
            $first_year = date('Y', strtotime($creation_year . " -" . ($statistics_yearly_count - 1) . " year"));
        } else {
            $first_year = $data->first_post_date->format('Y');
        }

        $yearly_dates = array();

        $i = 0;

        while (true) {
            $year = date('Y', strtotime($creation_year . " -" . $i . " year"));

            $yearly_dates[] = $year;

            if ($year == $first_year) {
                break;
            }

            $i++;
        }

        // Monthly
        if ($statistics_monthly_count != 0) {
            $first_month = date('Y-m', strtotime($creation_month . " -" . ($statistics_monthly_count - 1) . " month"));
        } else {
            $first_month = $data->first_post_date->format('Y-m');
        }

        $monthly_dates = array();

        $i = 0;

        while (true) {
            $month = date('Y-m', strtotime($creation_month . " -" . $i . " month"));

            $monthly_dates[] = $month;

            if ($month == $first_month) {
                break;
            }

            $i++;
        }

        $first_day = $data->first_post_date->format('Y-m-d');

        $daily_dates = array();

        $i = 0;

        while (true) {
            $day = date('Y-m-d', strtotime($data->creation_date . " -" . $i . " day"));

            $daily_dates[] = $day;

            if ($day == $first_day) {
                break;
            }

            $i++;
        }

        foreach ($data->categories as &$category) {
            $small_category = new stdClass();
            $small_category->term_id = $category->term_id;
            $small_category->name = $category->name;
            $small_category->slug = $category->slug;
            $category = $small_category;

            $category_status = isset($status[$category->term_id]) ? $status[$category->term_id] : array();

            $category->mcl_tags_ongoing = isset($category_status[MclSerialsStatus::RUNNING]) ? self::reduce_status_entries($category_status[MclSerialsStatus::RUNNING], true) : array();
            $category->mcl_tags_complete = isset($category_status[MclSerialsStatus::COMPLETE]) ? self::reduce_status_entries($category_status[MclSerialsStatus::COMPLETE], false) : array();
            $category->mcl_tags_abandoned = isset($category_status[MclSerialsStatus::ABANDONED]) ? self::reduce_status_entries($category_status[MclSerialsStatus::ABANDONED], false) : array();

            $category->mcl_tags_count_ongoing = self::count_tags_in_status($category->mcl_tags_ongoing);
            $category->mcl_tags_count_complete = self::count_tags_in_status($category->mcl_tags_complete);
            $category->mcl_tags_count_abandoned = self::count_tags_in_status($category->mcl_tags_abandoned);
            $category->mcl_tags_count = $category->mcl_tags_count_ongoing + $category->mcl_tags_count_complete + $category->mcl_tags_count_abandoned;

            $data->tags_count_ongoing += $category->mcl_tags_count_ongoing;
            $data->tags_count_complete += $category->mcl_tags_count_complete;
            $data->tags_count_abandoned += $category->mcl_tags_count_abandoned;
            $data->tags_count_total += $category->mcl_tags_count;

            if (MclHelpers::is_monitored_serial_category($category->term_id) && $category->mcl_tags_count_ongoing > 0) {
                $data->cat_serial_ongoing = true;
            }

            if (MclHelpers::is_monitored_serial_category($category->term_id) && $category->mcl_tags_count_complete > 0) {
                $data->cat_serial_complete = true;
            }

            if (MclHelpers::is_monitored_serial_category($category->term_id) && $category->mcl_tags_count_abandoned > 0) {
                $data->cat_serial_abandoned = true;
            }

            if (MclHelpers::is_monitored_recurring_category($category->term_id) && $category->mcl_tags_count_ongoing > 0) {
                $data->cat_recurring = true;
            }

            if (MclHelpers::is_monitored_non_serial_category($category->term_id) && $category->mcl_tags_count_ongoing > 0) {
                $data->cat_non_serial = true;
            }

            // Hourly graph
            if (!array_key_exists($category->term_id, $hourly_consumption)) {
                $hourly_consumption[$category->term_id] = array();
            }

            // Add missing hours
            for ($i = 0; $i < 24; $i++) {
                if (!array_key_exists($i, $hourly_consumption[$category->term_id])) {
                    $hourly_consumption[$category->term_id][$i] = 0;
                }
            }

            // Sort hours
            ksort($hourly_consumption[$category->term_id]);

            $category->mcl_hourly_data = $hourly_consumption[$category->term_id];

            // Monthly graph
            if (!array_key_exists($category->term_id, $monthly_consumption)) {
                $monthly_consumption[$category->term_id] = array();
            }

            foreach ($monthly_dates as $monthly_date) {
                if (!array_key_exists($monthly_date, $monthly_consumption[$category->term_id])) {
                    $monthly_consumption[$category->term_id][$monthly_date] = 0;
                }
            }

            krsort($monthly_consumption[$category->term_id]);

            if ($statistics_monthly_count != 0) {
                $category->mcl_monthly_data = array_slice($monthly_consumption[$category->term_id], 0, $statistics_monthly_count);
            } else {
                $category->mcl_monthly_data = $monthly_consumption[$category->term_id];
            }

            // Yearly graph
            // Add categorie when not already added
            if (!array_key_exists($category->term_id, $yearly_consumption)) {
                $yearly_consumption[$category->term_id] = array();
            }

            // Add missing dates in category
            foreach ($yearly_dates as $yearly_date) {
                if (!array_key_exists($yearly_date, $yearly_consumption[$category->term_id])) {
                    $yearly_consumption[$category->term_id][$yearly_date] = 0;
                }
            }

            // Sort dates
            ksort($yearly_consumption[$category->term_id]);

            if ($statistics_yearly_count != 0) {
                $category->mcl_yearly_data = array_slice($yearly_consumption[$category->term_id], - $statistics_yearly_count, $statistics_yearly_count, true);
                krsort($category->mcl_yearly_data);
            } else {
                $category->mcl_yearly_data = $yearly_consumption[$category->term_id];
                krsort($category->mcl_yearly_data);
            }

            // Daily cgraph
            if (!array_key_exists($category->term_id, $daily_consumption)) {
                $daily_consumption[$category->term_id] = array();
            }

            foreach ($daily_dates as $daily_date) {
                if (!array_key_exists($daily_date, $daily_consumption[$category->term_id])) {
                    $daily_consumption[$category->term_id][$daily_date] = 0;
                }
            }

            ksort($daily_consumption[$category->term_id]);

            if ($statistics_daily_count != 0) {
                $category->mcl_daily_data = array_slice($daily_consumption[$category->term_id], - $statistics_daily_count, $statistics_daily_count);
                krsort($category->mcl_daily_data);
            } else {
                $category->mcl_daily_data = $daily_consumption[$category->term_id];
                krsort($category->mcl_daily_data);
            }
        }

        unset($category);

        $data->average_consumption_development = self::get_average_consumption_development($data, $daily_consumption);

        // Most consumed
        uasort($data->tags, function ($a, $b) {
            if ($a->mcl_total == $b->mcl_total) {
                return 0;
            }
            return $a->mcl_total < $b->mcl_total ? 1 : -1;
        });

        // Get only the needed data
        $data->most_consumed = array_slice($data->tags, 0, MclSettings::get_statistics_most_consumed_count(), true);

        return $data;
    }

    private static function count_tags_in_status(&$letters)
    {
        $i = 0;

        foreach ($letters as &$letter) {
            $i += count($letter);
        }

        return $i;
    }

    private static function get_average_consumption_development(&$data, &$daily_consumption)
    {
        // Data array
        $acd = array();

        // Legend
        $legend_array = array();
        $legend_array[] = "Date";
        foreach ($data->categories as &$category) {
            $legend_array[] = $category->name;
        }
        $legend_array[] = __('Total', 'media-consumption-log');
        $acd[] = $legend_array;

        // Add dates
        $date_format = MclSettings::get_statistics_daily_date_format();

        foreach (reset($daily_consumption) as $key => $value) {
            $dates_array = array();
            $date = DateTime::createFromFormat('Y-m-d', $key);
            $dates_array[] = $date->format($date_format);
            $acd[] = $dates_array;
        }

        // Sum array
        $sum = array();

        for ($i = 0; $i < $data->number_of_days; $i++) {
            $sum[] = 0;
        }

        foreach ($data->categories as &$category) {
            $cat_sum = 0;

            $i = 0;

            foreach ($daily_consumption[$category->term_id] as &$day) {
                $cat_sum += $day;
                $sum[$i] += $cat_sum;
                $acd[$i + 1][] = number_format($cat_sum / ($i + 1), 2);

                $i++;
            }
        }

        for ($i = 0; $i < count($sum); $i++) {
            $acd[$i + 1][] = number_format($sum[$i] / ($i + 1), 2);
        }

        return $acd;
    }
}
