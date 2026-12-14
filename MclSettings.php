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

class MclSettings
{

    // Setting group name
    const SETTINGS_GROUP = "mcl-settings-group";
    const SETTINGS_UNITS_GROUP = "mcl-settings-units-group";
    // Setting names
    const SETTING_MONITORED_CATEGORIES_SERIAL = "mcl_setting_monitored_categories_serials";
    const SETTING_MONITORED_CATEGORIES_RECURRING = "mcl_setting_monitored_categories_recurring";
    const SETTING_MONITORED_CATEGORIES_NON_SERIAL = "mcl_setting_monitored_categories_non_serials";
    const SETTING_STATISTICS_DAILY_COUNT = "mcl_setting_statistics_daily_count";
    const SETTING_STATISTICS_DAILY_DATE_FORMAT = "mcl_setting_statistics_daily_date_format";
    const SETTING_STATISTICS_MONTHLY_COUNT = "mcl_setting_statistics_monthly_count";
    const SETTING_STATISTICS_MONTHLY_DATE_FORMAT = "mcl_setting_statistics_monthly_date_format";
    const SETTING_STATISTICS_YEARLY_COUNT = "mcl_setting_statistics_yearly_count";
    const SETTING_STATISTICS_AVERAGE_CONSUMPTION_DEVELOPMENT_MAX_DELTA = "mcl_setting_statistics_average_consumption_development_max_delta";
    const SETTING_STATISTICS_MOST_CONSUMED_COUNT = "mcl_setting_statistics_most_consumed_count";
    const SETTING_FORGOTTEN_MIN_DAYS = "mcl_setting_forgotten_min_days";
    const SETTING_OTHER_SEPARATOR = "mcl_setting_other_separator";
    const SETTING_OTHER_AND = "mcl_setting_other_and";
    const SETTING_OTHER_TO = "mcl_setting_other_to";
    // Setting unit prefix
    const SETTING_UNIT_PREFIX = "mcl_unit_";
    // Default values
    const DEFAULT_STATISTICS_DAILY_COUNT = 31;
    const DEFAULT_STATISTICS_MONTHLY_COUNT = 12;
    const DEFAULT_STATISTICS_YEARLY_COUNT = 0;
    const DEFAULT_STATISTICS_AVERAGE_CONSUMPTION_DEVELOPMENT_MAX_DELTA = 5;
    const DEFAULT_STATISTICS_MOST_CONSUMED_COUNT = 10;
    const DEFAULT_FORGOTTEN_MIN_DAYS = 91;
    const DEFAULT_OTHER_SEPARATOR = "-";

    // Option value when it is a whole number >= 0, otherwise the default
    private static function get_count($option, $default)
    {
        $value = get_option($option);

        return ((string) (int) $value === $value && (int) $value >= 0) ? $value : $default;
    }

    private static function get_text($option, $default)
    {
        $value = get_option($option);

        return empty($value) ? $default : $value;
    }

    // Keywords inside of titles are surrounded by spaces
    private static function get_keyword($option, $default)
    {
        return " " . trim(self::get_text($option, $default)) . " ";
    }

    // Getter
    public static function get_monitored_categories_serials()
    {
        return get_option(self::SETTING_MONITORED_CATEGORIES_SERIAL);
    }

    public static function get_monitored_categories_recurring()
    {
        return get_option(self::SETTING_MONITORED_CATEGORIES_RECURRING);
    }

    public static function get_monitored_categories_non_serials()
    {
        return get_option(self::SETTING_MONITORED_CATEGORIES_NON_SERIAL);
    }

    private static function get_all_monitored_category_ids()
    {
        return MclHelpers::ids(self::get_monitored_categories_serials() . "," . self::get_monitored_categories_recurring() . "," . self::get_monitored_categories_non_serials());
    }

    public static function get_all_monitored_categories()
    {
        $ids = self::get_all_monitored_category_ids();

        return empty($ids) ? [] : get_categories(['hide_empty' => 0, 'include' => $ids]);
    }

    public static function get_statistics_daily_count()
    {
        return self::get_count(self::SETTING_STATISTICS_DAILY_COUNT, self::DEFAULT_STATISTICS_DAILY_COUNT);
    }

    public static function get_statistics_daily_date_format()
    {
        return self::get_text(self::SETTING_STATISTICS_DAILY_DATE_FORMAT, __('Y-m-d', 'media-consumption-log'));
    }

    public static function get_statistics_monthly_count()
    {
        return self::get_count(self::SETTING_STATISTICS_MONTHLY_COUNT, self::DEFAULT_STATISTICS_MONTHLY_COUNT);
    }

    public static function get_statistics_monthly_date_format()
    {
        return self::get_text(self::SETTING_STATISTICS_MONTHLY_DATE_FORMAT, __('Y-m', 'media-consumption-log'));
    }

    public static function get_statistics_yearly_count()
    {
        return self::get_count(self::SETTING_STATISTICS_YEARLY_COUNT, self::DEFAULT_STATISTICS_YEARLY_COUNT);
    }

    public static function get_statistics_average_consumption_development_max_delta()
    {
        $value = get_option(self::SETTING_STATISTICS_AVERAGE_CONSUMPTION_DEVELOPMENT_MAX_DELTA);

        return (is_numeric($value) && $value >= 0) ? $value : self::DEFAULT_STATISTICS_AVERAGE_CONSUMPTION_DEVELOPMENT_MAX_DELTA;
    }

    public static function get_statistics_most_consumed_count()
    {
        return self::get_count(self::SETTING_STATISTICS_MOST_CONSUMED_COUNT, self::DEFAULT_STATISTICS_MOST_CONSUMED_COUNT);
    }

    public static function get_forgotten_min_days()
    {
        return self::get_count(self::SETTING_FORGOTTEN_MIN_DAYS, self::DEFAULT_FORGOTTEN_MIN_DAYS);
    }

    public static function get_other_separator()
    {
        return self::get_keyword(self::SETTING_OTHER_SEPARATOR, self::DEFAULT_OTHER_SEPARATOR);
    }

    public static function get_other_and()
    {
        return self::get_keyword(self::SETTING_OTHER_AND, __('and', 'media-consumption-log'));
    }

    public static function get_other_to()
    {
        return self::get_keyword(self::SETTING_OTHER_TO, __('to', 'media-consumption-log'));
    }

    public static function get_unit_of_category($category)
    {
        return self::get_text(self::SETTING_UNIT_PREFIX . $category->term_id, $category->name);
    }

    // Sanitizing of the settings
    public static function sanitize_ids($value)
    {
        return implode(',', MclHelpers::ids($value));
    }

    public static function sanitize_count($value)
    {
        $value = trim((string) $value);

        return ctype_digit($value) ? (string) (int) $value : '';
    }

    public static function sanitize_number($value)
    {
        $value = trim((string) $value);

        return (is_numeric($value) && $value >= 0) ? $value : '';
    }

    // Setting page
    public static function register_settings()
    {
        $settings = [
            self::SETTING_MONITORED_CATEGORIES_SERIAL => [self::class, 'sanitize_ids'],
            self::SETTING_MONITORED_CATEGORIES_RECURRING => [self::class, 'sanitize_ids'],
            self::SETTING_MONITORED_CATEGORIES_NON_SERIAL => [self::class, 'sanitize_ids'],
            self::SETTING_STATISTICS_DAILY_COUNT => [self::class, 'sanitize_count'],
            self::SETTING_STATISTICS_DAILY_DATE_FORMAT => 'sanitize_text_field',
            self::SETTING_STATISTICS_MONTHLY_COUNT => [self::class, 'sanitize_count'],
            self::SETTING_STATISTICS_MONTHLY_DATE_FORMAT => 'sanitize_text_field',
            self::SETTING_STATISTICS_YEARLY_COUNT => [self::class, 'sanitize_count'],
            self::SETTING_STATISTICS_AVERAGE_CONSUMPTION_DEVELOPMENT_MAX_DELTA => [self::class, 'sanitize_number'],
            self::SETTING_STATISTICS_MOST_CONSUMED_COUNT => [self::class, 'sanitize_count'],
            self::SETTING_FORGOTTEN_MIN_DAYS => [self::class, 'sanitize_count'],
            self::SETTING_OTHER_SEPARATOR => 'sanitize_text_field',
            self::SETTING_OTHER_AND => 'sanitize_text_field',
            self::SETTING_OTHER_TO => 'sanitize_text_field',
        ];

        foreach ($settings as $setting => $sanitize_callback) {
            register_setting(self::SETTINGS_GROUP, $setting, $sanitize_callback);
        }

        foreach (self::get_unit_categories() as $category) {
            register_setting(self::SETTINGS_UNITS_GROUP, self::SETTING_UNIT_PREFIX . $category->term_id, 'sanitize_text_field');
        }
    }

    // Serial and recurring categories have units
    private static function get_unit_categories()
    {
        $ids = MclHelpers::ids(self::get_monitored_categories_serials() . "," . self::get_monitored_categories_recurring());

        return empty($ids) ? [] : get_categories(['hide_empty' => 0, 'include' => $ids]);
    }

    public static function rebuild_data()
    {
        MclHelpers::check_ajax_permission();

        MclData::update_data();

        $memory_usage = memory_get_usage();
        $memory_limit = wp_convert_hr_to_bytes(WP_MEMORY_LIMIT);

        printf(__("Rebuilding data done!\n\n%s queries in %s seconds.\n%s out of %s (%s%%) memory used.\nPeak memory usage %s.", 'media-consumption-log'), get_num_queries(), timer_stop(), size_format($memory_usage, 2), size_format($memory_limit, 2), round($memory_usage / $memory_limit * 100), size_format(memory_get_peak_usage(), 2));
        wp_die();
    }

    public static function rename_serial()
    {
        MclHelpers::check_ajax_permission();

        $old_name = sanitize_text_field(wp_unslash($_POST['current_name'] ?? ''));
        $new_name = sanitize_text_field(wp_unslash($_POST['new_name'] ?? ''));

        if (empty($old_name) || empty($new_name)) {
            wp_die(__("\"Current serial name\" and/or \"New serial name\" can't be empty!", 'media-consumption-log'));
        }

        $tag = get_term_by("name", $old_name, "post_tag");

        if (empty($tag)) {
            wp_die(__("Can't find the serial!", 'media-consumption-log'));
        }

        if (get_term_by("name", $new_name, "post_tag")) {
            wp_die(__("There is already a serial with this name!", 'media-consumption-log'));
        }

        $posts = get_posts(['tag__in' => $tag->term_id, 'posts_per_page' => -1]);

        // No rebuild of MclData after every post, only once at the end
        remove_action('save_post', ['MclAdminHooks', 'save_post']);

        foreach ($posts as $post) {
            wp_update_post(wp_slash([
                'ID' => $post->ID,
                'post_title' => MclTitle::rename($post->post_title, wp_specialchars_decode($tag->name), $new_name),
                'post_name' => '',
            ]));
        }

        add_action('save_post', ['MclAdminHooks', 'save_post']);

        // Rename the tag and also update the slug
        wp_update_term($tag->term_id, 'post_tag', wp_slash(['name' => $new_name, 'slug' => '']));

        MclData::update_data();

        wp_die(sprintf(__("Renamed \"%s\" to \"%s\"!\n%s post titles changed.", 'media-consumption-log'), $old_name, $new_name, count($posts)));
    }

    // Repairs the titles of all posts with one error (spaces, name or case) of the section "Errors in titles"
    public static function repair_titles()
    {
        MclHelpers::check_ajax_permission();

        $error = sanitize_key(wp_unslash($_POST['error'] ?? ''));

        if (!in_array($error, ['spaces', 'name', 'case'], true)) {
            wp_die(__("This error can't be repaired automatically!", 'media-consumption-log'));
        }

        // Found again, the list on the page could be outdated
        $posts = self::get_posts_with_title_errors()[$error]['posts'] ?? [];
        $count = 0;

        // No rebuild of MclData after every post, only once at the end. The slug (post_name) stays, so links keep working.
        remove_action('save_post', ['MclAdminHooks', 'save_post']);

        foreach ($posts as $post) {
            if ($post->new_title !== null && $post->new_title !== $post->post_title) {
                wp_update_post(wp_slash(['ID' => $post->ID, 'post_title' => $post->new_title]));
                $count++;
            }
        }

        add_action('save_post', ['MclAdminHooks', 'save_post']);

        MclData::update_data();

        wp_die(sprintf(__("%s post titles repaired.", 'media-consumption-log'), $count));
    }

    public static function create_page()
    {
        MclHelpers::check_page_permission();

        if (isset($_GET["settings-updated"]) && $_GET["settings-updated"] == "true") {
            MclData::update_data();
        }

        MclHelpers::template('settings', [
            'fields' => [
                'monitored_categories' => self::monitored_category_fields(),
                'statistics' => self::statistics_fields(),
                'forgotten' => self::forgotten_fields(),
                'other' => self::other_fields(),
                'units' => array_map(fn($category) => [self::SETTING_UNIT_PREFIX . $category->term_id, $category->name, self::get_unit_of_category($category), null], self::get_unit_categories()),
            ],
            'categories_string' => MclHelpers::build_all_categories_string(get_categories(['hide_empty' => 0]), true),
            'has_serials' => !empty(self::get_monitored_categories_serials()),
            'posts_without_mcl_number' => self::get_posts_without_mcl_number(),
            'posts_with_title_errors' => self::get_posts_with_title_errors(),
        ]);
    }

    private static function monitored_category_fields()
    {
        return [
            [self::SETTING_MONITORED_CATEGORIES_SERIAL, __('Serials', 'media-consumption-log'), self::get_monitored_categories_serials(), __('IDs of the categories which have episodes or chapters. These categories will be visible in the Statistics, Status, Quick Post and Serials Status. Example: 2,4,43,50,187,204,548,727', 'media-consumption-log')],
            [self::SETTING_MONITORED_CATEGORIES_RECURRING, __('Recurring', 'media-consumption-log'), self::get_monitored_categories_recurring(), __('IDs of the categories which have recurring things but no numbering. These categories will be visible in the Statistics, Status and Quick Post, but not in Serials Status. Example: 1012', 'media-consumption-log')],
            [self::SETTING_MONITORED_CATEGORIES_NON_SERIAL, __('Non serials', 'media-consumption-log'), self::get_monitored_categories_non_serials(), __('IDs of the categories which are visible in Statistics and Status, but not in Quick Post and Serials Status. Example: 45,75,284,873', 'media-consumption-log')],
        ];
    }

    private static function statistics_fields()
    {
        return [
            [self::SETTING_STATISTICS_DAILY_COUNT, __('Daily statistics size', 'media-consumption-log'), self::get_statistics_daily_count(), __('Please insert the number of days the daily statistic should cover. If you insert 0 the days since the first post will be covered. <strong>Attention:</strong> The graph can get really big! Default:', 'media-consumption-log') . ' ' . self::DEFAULT_STATISTICS_DAILY_COUNT],
            [self::SETTING_STATISTICS_DAILY_DATE_FORMAT, __('Daily date format', 'media-consumption-log'), self::get_statistics_daily_date_format(), __('Format for dates on the daily statistics page. Default:', 'media-consumption-log') . ' ' . __('Y-m-d', 'media-consumption-log')],
            [self::SETTING_STATISTICS_MONTHLY_COUNT, __('Monthly statistics size', 'media-consumption-log'), self::get_statistics_monthly_count(), __('Please insert the number of months the statistic should cover. If you insert 0 the months since the first post will be covered. Default:', 'media-consumption-log') . ' ' . self::DEFAULT_STATISTICS_MONTHLY_COUNT],
            [self::SETTING_STATISTICS_MONTHLY_DATE_FORMAT, __('Monthly date format', 'media-consumption-log'), self::get_statistics_monthly_date_format(), __('Format for dates on the monthly statistics page. Default:', 'media-consumption-log') . ' ' . __('Y-m', 'media-consumption-log')],
            [self::SETTING_STATISTICS_YEARLY_COUNT, __('Yearly statistics size', 'media-consumption-log'), self::get_statistics_yearly_count(), __('Please insert the number of years the statistic should cover. If you insert 0 the years since the first post will be covered. Default:', 'media-consumption-log') . ' ' . self::DEFAULT_STATISTICS_YEARLY_COUNT],
            [self::SETTING_STATISTICS_AVERAGE_CONSUMPTION_DEVELOPMENT_MAX_DELTA, __('Average consumption development max delta', 'media-consumption-log'), self::get_statistics_average_consumption_development_max_delta(), __('When you start to track your consumption, there could be big fluctuations of the average consumption development. So with this option you can restrict the max y-value, the max delta is added to the last value. When you enter 0 the chart shows all data. Default:', 'media-consumption-log') . ' ' . self::DEFAULT_STATISTICS_AVERAGE_CONSUMPTION_DEVELOPMENT_MAX_DELTA],
            [self::SETTING_STATISTICS_MOST_CONSUMED_COUNT, __('Most consumed count', 'media-consumption-log'), self::get_statistics_most_consumed_count(), __('Number of entries in the most consumed statistic. Default:', 'media-consumption-log') . ' ' . self::DEFAULT_STATISTICS_MOST_CONSUMED_COUNT],
        ];
    }

    private static function forgotten_fields()
    {
        return [
            [self::SETTING_FORGOTTEN_MIN_DAYS, __('Minimal count of days', 'media-consumption-log'), trim(self::get_forgotten_min_days()), __('Minimal number of days the last post of a serial must be old to be shown in forgotten. Default:', 'media-consumption-log') . ' ' . self::DEFAULT_FORGOTTEN_MIN_DAYS],
        ];
    }

    private static function other_fields()
    {
        return [
            [self::SETTING_OTHER_SEPARATOR, __('Separator', 'media-consumption-log'), trim(self::get_other_separator()), __('Define a separator which separates the title from the episode/chapter number. Spaces are added on both sides. Default:', 'media-consumption-log') . ' ' . self::DEFAULT_OTHER_SEPARATOR],
            [self::SETTING_OTHER_AND, __('mcl_number "and"', 'media-consumption-log'), trim(self::get_other_and()), __('When the keyword is in the episode/chapter number the mcl_number will be set to 2. Spaces are added on both sides. Default:', 'media-consumption-log') . ' ' . __('and', 'media-consumption-log')],
            [self::SETTING_OTHER_TO, __('mcl_number "to"', 'media-consumption-log'), trim(self::get_other_to()), __('When the keyword is in the episode/chapter number the mcl_number will be set to last number - first number + 1. Spaces are added on both sides. Default:', 'media-consumption-log') . ' ' . __('to', 'media-consumption-log')],
        ];
    }

    /**
     * Published posts of the serial categories with errors in the title (MclTitle::errors), grouped by error.
     *
     * @return array[] [error key => ['label' => string, 'posts' => [post, ...]]], only errors with posts.
     *                 post: ID, post_title, tag_names, new_title (null when it can't be repaired automatically)
     */
    public static function get_posts_with_title_errors()
    {
        global $wpdb;

        $ids = MclHelpers::ids(self::get_monitored_categories_serials());

        if (empty($ids)) {
            return [];
        }

        // One row per post and tag
        $rows = $wpdb->get_results("
            SELECT DISTINCT p.ID, p.post_title, tag.name AS tag_name
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID
            INNER JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id = r.term_taxonomy_id
                                               AND t.taxonomy = 'category'
                                               AND t.term_id IN (" . implode(',', $ids) . ")
            LEFT JOIN ({$wpdb->term_relationships} tag_r
                       INNER JOIN {$wpdb->term_taxonomy} tag_t ON tag_t.term_taxonomy_id = tag_r.term_taxonomy_id
                                                              AND tag_t.taxonomy = 'post_tag'
                       INNER JOIN {$wpdb->terms} tag ON tag.term_id = tag_t.term_id)
                   ON tag_r.object_id = p.ID
            WHERE p.post_type = 'post'
              AND p.post_status = 'publish'
            ORDER BY p.ID
        ");

        $posts = [];

        foreach ($rows as $row) {
            $posts[$row->ID] = $posts[$row->ID] ?? (object) ['ID' => $row->ID, 'post_title' => $row->post_title, 'tag_names' => []];

            if ($row->tag_name !== null) {
                $posts[$row->ID]->tag_names[] = MclCommaInTags::replace(wp_specialchars_decode($row->tag_name, ENT_QUOTES));
            }
        }

        $groups = [
            'name' => __('Name differs from the tag', 'media-consumption-log'),
            'case' => __('Upper and lower case differ from the tag (renaming the serial does not find these posts)', 'media-consumption-log'),
            'no_tag' => __('No tag', 'media-consumption-log'),
            'separator' => sprintf(__('Separator "%s" is missing', 'media-consumption-log'), trim(self::get_other_separator())),
            'spaces' => __('Spaces at the start, at the end or double', 'media-consumption-log'),
        ];
        $groups = array_map(fn($label) => ['label' => $label, 'posts' => []], $groups);

        foreach ($posts as $post) {
            foreach (MclTitle::errors($post->post_title, $post->tag_names) as $error) {
                $groups[$error]['posts'][] = (object) ((array) $post + ['new_title' => MclTitle::repair($post->post_title, $post->tag_names, $error)]);
            }
        }

        return array_filter($groups, fn($group) => !empty($group['posts']));
    }

    private static function get_posts_without_mcl_number()
    {
        global $wpdb;

        $ids = self::get_all_monitored_category_ids();

        if (empty($ids)) {
            return [];
        }

        return $wpdb->get_results("
            SELECT p.ID, p.post_title
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID
            INNER JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id = r.term_taxonomy_id
                                               AND t.taxonomy = 'category'
                                               AND t.term_id IN (" . implode(',', $ids) . ")
            LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
                                         AND m.meta_key = '" . MclNumber::META_KEY . "'
            WHERE p.post_type = 'post'
              AND p.post_status = 'publish'
              AND (m.meta_value IS NULL OR TRIM(m.meta_value) = '')
            ORDER BY p.ID
        ");
    }
}
