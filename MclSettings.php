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
    // Admin page of the settings, see MclAdminHooks::admin_menu
    const PAGE_SLUG = 'mcl-settings';
    const SETTINGS_GROUP = "mcl-settings-group";
    const SETTINGS_UNITS_GROUP = "mcl-settings-units-group";
    const SETTINGS_HALF_STEPS_GROUP = "mcl-settings-half-steps-group";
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
    // Tag and category combinations which count half steps, ["<tag id>-<category id>", ...]
    const SETTING_HALF_STEPS = "mcl_setting_half_steps";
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

    /**
     * Tag and category combinations which count half steps ("Chapter 12.5")
     *
     * @return string[] "<tag id>-<category id>"
     */
    public static function get_half_steps()
    {
        $value = get_option(self::SETTING_HALF_STEPS);

        return is_array($value) ? $value : [];
    }

    // The tag counts half steps in the category: "to" counts every half step, Quick Post offers the next half step
    public static function is_half_steps($tag_id, $cat_id)
    {
        return in_array($tag_id . '-' . $cat_id, self::get_half_steps(), true);
    }

    // A post with a tag and category which count half steps
    public static function is_half_steps_post($post_id)
    {
        foreach (wp_get_post_tags($post_id, ['fields' => 'ids']) as $tag_id) {
            foreach (wp_get_post_categories($post_id) as $cat_id) {
                if (self::is_half_steps($tag_id, $cat_id)) {
                    return true;
                }
            }
        }

        return false;
    }

    // Serials of the tab "Half steps": the set ones, plus the one from the selects (add_tag, add_cat) or without the
    // one of the remove button (remove)
    public static function sanitize_half_steps($value)
    {
        $value = (array) $value;
        $remove = $value['remove'] ?? '';
        $cat_id = $value['add_cat'] ?? '';
        $tag_id = $value['add_tag'] ?? '';

        unset($value['add_tag'], $value['add_cat'], $value['remove']);

        if (!empty($remove) && is_string($remove)) {
            $value = array_filter($value, fn($item) => $item !== $remove);
        } elseif (is_string($cat_id) && is_string($tag_id) && !empty($cat_id) && !empty($tag_id)) {
            $value[] = (int) $tag_id . '-' . (int) $cat_id;
        }

        return array_values(array_unique(array_filter($value, fn($item) => is_string($item) && preg_match('/^\d+-\d+$/', $item))));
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

        register_setting(self::SETTINGS_HALF_STEPS_GROUP, self::SETTING_HALF_STEPS, [self::class, 'sanitize_half_steps']);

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

    // Rebuilds the data, answers with the measurements for the tab "Tools" (templates/settings-rebuild-result.php)
    public static function rebuild_data()
    {
        global $wpdb;

        MclHelpers::check_ajax_permission();

        // Peak of the rebuild only, not of the whole request (PHP 8.2 or newer)
        if (function_exists('memory_reset_peak_usage')) {
            memory_reset_peak_usage();
        }

        $queries = get_num_queries();
        $memory = memory_get_usage();
        $usage = function_exists('getrusage') ? getrusage() : null;
        $start = microtime(true);

        $data = MclData::update_data();

        $seconds = microtime(true) - $start;
        $usage_after = $usage ? getrusage() : null;
        $cpu = fn($u, $type) => $u["ru_{$type}.tv_sec"] + $u["ru_{$type}.tv_usec"] / 1000000;

        MclHelpers::template('settings-rebuild-result', [
            'seconds' => $seconds,
            'build' => MclData::get_last_build(),
            'tags' => count($data->tags ?? []),
            'categories' => count($data->categories),
            'queries' => get_num_queries() - $queries,
            'memory_before' => $memory,
            'memory_after' => memory_get_usage(),
            'peak_memory' => memory_get_peak_usage(),
            'peak_reset' => function_exists('memory_reset_peak_usage'),
            'memory_limit' => wp_convert_hr_to_bytes(WP_MEMORY_LIMIT),
            'php_memory_limit' => ini_get('memory_limit'),
            'cpu_user' => $usage ? $cpu($usage_after, 'utime') - $cpu($usage, 'utime') : null,
            'cpu_system' => $usage ? $cpu($usage_after, 'stime') - $cpu($usage, 'stime') : null,
            'php_version' => PHP_VERSION,
            'opcache' => function_exists('opcache_get_status') && (opcache_get_status(false)['opcache_enabled'] ?? false),
            'max_execution_time' => ini_get('max_execution_time'),
            'db_version' => $wpdb->db_server_info(),
        ]);

        wp_die();
    }

    // Repairs all posts of one group of the section "Post check": spaces, name, case (title) or mcl_number
    public static function repair_posts()
    {
        MclHelpers::check_ajax_permission();

        $group = sanitize_key(wp_unslash($_POST['group'] ?? ''));

        if (!in_array($group, ['spaces', 'name', 'case', 'mcl_number'], true)) {
            wp_die(__("This error can't be repaired automatically!", 'media-consumption-log'));
        }

        // Checked again, the list on the page could be outdated
        $posts = self::get_post_check()['repairable'][$group]['posts'] ?? [];
        $count = 0;

        // No rebuild of MclData after every post, only once at the end. The slug (post_name) stays, so links keep working.
        remove_action('save_post', ['MclAdminHooks', 'save_post']);

        foreach ($posts as $post) {
            if ($group == 'mcl_number') {
                update_post_meta($post->ID, MclNumber::META_KEY, $post->new_value);
                $count++;
            } else if ($post->new_value !== $post->post_title) {
                wp_update_post(wp_slash(['ID' => $post->ID, 'post_title' => $post->new_value]));
                $count++;
            }
        }

        add_action('save_post', ['MclAdminHooks', 'save_post']);

        MclData::update_data();

        wp_die(sprintf(__('%s posts repaired.', 'media-consumption-log'), $count));
    }

    // Sets the mcl_number of one post of the part "To check" to the value from the title (or 1 for non serials)
    public static function fix_mcl_number()
    {
        MclHelpers::check_ajax_permission();

        $group = sanitize_key(wp_unslash($_POST['group'] ?? ''));
        $post_id = (int) ($_POST['post_id'] ?? 0);

        // Checked again, the post could have been changed since the page was loaded
        $posts = array_filter(self::get_post_check()['check'][$group]['posts'] ?? [], fn($post) => $post->ID == $post_id && $post->new_value !== null);

        if (empty($posts)) {
            wp_die(esc_html__('This post was changed in the meantime, please load the page again.', 'media-consumption-log'), 409);
        }

        $post = reset($posts);

        update_post_meta($post->ID, MclNumber::META_KEY, $post->new_value);
        MclData::update_data();

        wp_die(esc_html(sprintf(__('Set to %s', 'media-consumption-log'), $post->new_value)));
    }

    public static function create_page()
    {
        MclHelpers::check_page_permission();

        if (isset($_GET["settings-updated"]) && $_GET["settings-updated"] == "true") {
            MclData::update_data();
        }

        $tabs = [
            'general' => __('General settings', 'media-consumption-log'),
            'units' => __('Units', 'media-consumption-log'),
            'half-steps' => __('Half steps', 'media-consumption-log'),
            'post-check' => __('Post check', 'media-consumption-log'),
            'tools' => __('Tools', 'media-consumption-log'),
        ];
        $tab = sanitize_key(wp_unslash($_GET['tab'] ?? ''));
        $tab = isset($tabs[$tab]) ? $tab : 'general';

        // Only the data of the active tab, the post check reads all posts
        $tab_vars = [
            'general' => fn() => [
        'fields' => [
            'monitored_categories' => self::monitored_category_fields(),
            'statistics' => self::statistics_fields(),
            'forgotten' => self::forgotten_fields(),
            'other' => self::other_fields(),
        ],
        'categories_string' => MclHelpers::build_all_categories_string(get_categories(['hide_empty' => 0]), true),
            ],
            'units' => fn() => [
        'fields' => ['units' => array_map(fn($category) => [self::SETTING_UNIT_PREFIX . $category->term_id, $category->name, self::get_unit_of_category($category), null], self::get_unit_categories())],
        'has_serials' => !empty(self::get_monitored_categories_serials()),
            ],
            'half-steps' => fn() => [
        'serials' => self::get_half_step_serials(),
        'categories' => get_categories(['hide_empty' => 0, 'include' => MclHelpers::ids(self::get_monitored_categories_serials()) ?: [0]]),
        'tags' => self::get_serial_tags(),
            ],
            'post-check' => fn() => ['post_check' => self::get_post_check()],
            'tools' => fn() => [],
        ];

        MclHelpers::template('settings', [
            'tabs' => $tabs,
            'tab' => $tab,
            'page_url' => admin_url('admin.php?page=' . self::PAGE_SLUG),
            'tab_vars' => $tab_vars[$tab](),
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
            [self::SETTING_FORGOTTEN_MIN_DAYS, __('Minimal count of days', 'media-consumption-log'), trim(self::get_forgotten_min_days()), __('Minimal number of days the last post of a serial must be old to be shown in Forgotten serials. Default:', 'media-consumption-log') . ' ' . self::DEFAULT_FORGOTTEN_MIN_DAYS],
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
     * Conspicuous mcl_numbers for the part "To check": maybe correct, but worth a look. 0 is left out, it's meant to
     * hide posts from the statistics.
     *
     * @param object   $post             Post of MclSettings::get_post_check with mcl_number
     * @param string[] $multi_part_words MclSettings::get_multi_part_words
     * @param callable $add              Adds the post to a group
     */
    private static function check_mcl_number($post, $multi_part_words, $add)
    {
        $mcl_number = trim((string) $post->mcl_number);

        if ($mcl_number === '0' || ltrim($mcl_number, '0') === '') {
            return;
        }

        if (!$post->serial) {
            if ((int) $mcl_number != 1) {
                $add('check', 'mcl_one_part', $post, 1);
            }

            return;
        }

        $from_title = MclTitle::clear_mcl_number($post->post_title, $post->half_steps);

        if ($from_title !== null && $from_title != (int) $mcl_number && !in_array(MclTitle::unit_word($post->post_title), $multi_part_words, true)) {
            $add('check', 'mcl_differs', $post, $from_title);
        }
    }

    /**
     * Words like "Season" which mostly have more than one part in the serial posts with mcl_number
     * ("Name - Season 2" with mcl_number 12), so "one part = 1" is not clear for them
     *
     * @param object[] $posts Posts of MclSettings::get_post_check
     * @return string[]
     */
    private static function get_multi_part_words($posts)
    {
        $counts = [];

        foreach ($posts as $post) {
            $word = $post->serial && !$post->mcl_missing ? MclTitle::unit_word($post->post_title) : null;

            if ($word !== null) {
                $counts[$word][(int) $post->mcl_number > 1 ? 'more' : 'one'] = ($counts[$word][(int) $post->mcl_number > 1 ? 'more' : 'one'] ?? 0) + 1;
            }
        }

        return array_keys(array_filter($counts, fn($count) => ($count['more'] ?? 0) > ($count['one'] ?? 0)));
    }

    /**
     * Published posts of the monitored categories with problems, in groups which can be repaired automatically
     * (MclSettings::repair_posts) and groups which must be repaired by hand. The title is only checked in serial
     * categories (MclTitle::errors), the mcl_number in all monitored categories.
     *
     * @return array[] ['repairable' => groups, 'manual' => groups, 'check' => groups], all groups, also without posts.
     *                 group: ['label' => string, 'posts' => [post, ...]]
     *                 post: ID, post_title, tag_names, mcl_number (stored),
     *                 new_value (repaired title or mcl_number in repairable groups, mcl_number from the title in check groups)
     */
    public static function get_post_check()
    {
        global $wpdb;

        $ids = self::get_all_monitored_category_ids();

        // One row per post, category and tag
        $rows = [];

        if (!empty($ids)) {
            $rows = $wpdb->get_results("
                SELECT DISTINCT p.ID, p.post_title, p.post_date, t.term_id AS cat_id, tag.term_id AS tag_id, tag.name AS tag_name, m.meta_value AS mcl_number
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
                LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
                                             AND m.meta_key = '" . MclNumber::META_KEY . "'
                WHERE p.post_type = 'post'
                  AND p.post_status = 'publish'
                ORDER BY p.ID
            ");
        }

        $posts = [];
        $cat_names = [];

        foreach ($rows as $row) {
            $post = $posts[$row->ID] = $posts[$row->ID] ?? (object) ['ID' => $row->ID, 'post_title' => $row->post_title, 'post_date' => $row->post_date, 'tag_names' => [], 'cat_names' => [], 'serial' => false, 'half_steps' => false, 'mcl_missing' => true, 'mcl_number' => null];
            $tag_name = $row->tag_name === null ? null : MclCommaInTags::replace(wp_specialchars_decode($row->tag_name, ENT_QUOTES));

            if ($tag_name !== null && !in_array($tag_name, $post->tag_names, true)) {
                $post->tag_names[] = $tag_name;
            }

            $cat_name = $cat_names[$row->cat_id] ??= get_cat_name($row->cat_id);

            if (!in_array($cat_name, $post->cat_names, true)) {
                $post->cat_names[] = $cat_name;
            }

            $post->serial = $post->serial || MclHelpers::is_monitored_serial_category($row->cat_id);
            $post->half_steps = $post->half_steps || ($row->tag_id !== null && self::is_half_steps($row->tag_id, $row->cat_id));
            // An invalid mcl_number ("1.5", "-1", text) is handled like a missing one
            $post->mcl_missing = $post->mcl_missing && !ctype_digit(trim((string) $row->mcl_number));
            $post->mcl_number = trim((string) $row->mcl_number) === '' ? $post->mcl_number : $row->mcl_number;
        }

        $groups = [
            'repairable' => [
                'spaces' => __('Spaces at the start, at the end or double', 'media-consumption-log'),
                'name' => __('Name differs from the tag', 'media-consumption-log'),
                'case' => __('Upper and lower case differ from the tag', 'media-consumption-log'),
                'mcl_number' => __('Posts without or with an invalid mcl_number', 'media-consumption-log'),
            ],
            'manual' => [
                'separator' => sprintf(__('Separator "%s" is missing', 'media-consumption-log'), trim(self::get_other_separator())),
                'no_tag' => __('No tag', 'media-consumption-log'),
                'several_tags' => __('Name differs from the tags (several tags)', 'media-consumption-log'),
                'mcl_number' => __('Posts without or with an invalid mcl_number, not clear from the title', 'media-consumption-log'),
            ],
            'check' => [
                'mcl_differs' => __('mcl_number differs from the title', 'media-consumption-log'),
                'mcl_one_part' => __('Non serial or recurring post with mcl_number other than 1', 'media-consumption-log'),
            ],
        ];
        $groups = array_map(fn($part) => array_map(fn($label) => ['label' => $label, 'posts' => []], $part), $groups);
        $add = function ($part, $group, $post, $new_value = null) use (&$groups) {
            $groups[$part][$group]['posts'][] = (object) ['ID' => $post->ID, 'post_title' => $post->post_title, 'post_date' => $post->post_date, 'tag_names' => $post->tag_names, 'cat_names' => $post->cat_names, 'mcl_number' => $post->mcl_number, 'new_value' => $new_value];
        };

        $multi_part_words = self::get_multi_part_words($posts);

        foreach ($posts as $post) {
            if ($post->serial) {
                foreach (MclTitle::errors($post->post_title, $post->tag_names) as $error) {
                    $new_title = MclTitle::repair($post->post_title, $post->tag_names, $error);

                    if ($new_title !== null) {
                        $add('repairable', $error, $post, $new_title);
                    } else {
                        // Name or case with several tags, it's not clear which tag is the serial
                        $add('manual', in_array($error, ['name', 'case'], true) ? 'several_tags' : $error, $post);
                    }
                }
            }

            if ($post->mcl_missing) {
                // A post of a non serial or recurring category is one part, a serial only when it's clear from the title
                $mcl_number = !$post->serial ? 1 : MclTitle::clear_mcl_number($post->post_title, $post->half_steps);

                if ($mcl_number !== null && !in_array(MclTitle::unit_word($post->post_title), $multi_part_words, true)) {
                    $add('repairable', 'mcl_number', $post, $mcl_number);
                } else {
                    $add('manual', 'mcl_number', $post);
                }
            } else {
                self::check_mcl_number($post, $multi_part_words, $add);
            }
        }

        // Also the groups without posts, so the page shows everything that is checked
        return $groups;
    }

    /**
     * Set serials for the tab "Half steps" with their posts and posts with a half step ("Chapter 12.5"), most half
     * steps first
     *
     * @return object[] key ("<tag id>-<category id>"), tag_name, cat_name, posts, half_posts, checked
     */
    private static function get_half_step_serials()
    {
        global $wpdb;

        $ids = MclHelpers::ids(self::get_monitored_categories_serials());

        if (empty($ids)) {
            return [];
        }

        $rows = $wpdb->get_results("
            SELECT p.post_title, t.term_id AS cat_id, tag.term_id AS tag_id, tag.name AS tag_name
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID
            INNER JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id = r.term_taxonomy_id
                                               AND t.taxonomy = 'category'
                                               AND t.term_id IN (" . implode(',', $ids) . ")
            INNER JOIN {$wpdb->term_relationships} tag_r ON tag_r.object_id = p.ID
            INNER JOIN {$wpdb->term_taxonomy} tag_t ON tag_t.term_taxonomy_id = tag_r.term_taxonomy_id
                                                   AND tag_t.taxonomy = 'post_tag'
            INNER JOIN {$wpdb->terms} tag ON tag.term_id = tag_t.term_id
            WHERE p.post_type = 'post'
              AND p.post_status = 'publish'
        ");

        $half_steps = self::get_half_steps();
        $serials = [];

        foreach ($rows as $row) {
            $key = $row->tag_id . '-' . $row->cat_id;
            $serial = $serials[$key] = $serials[$key] ?? (object) [
                        'key' => $key,
                        'tag_name' => MclCommaInTags::replace(wp_specialchars_decode($row->tag_name, ENT_QUOTES)),
                        'cat_name' => get_cat_name($row->cat_id),
                        'posts' => 0,
                        'half_posts' => 0,
                        'checked' => in_array($key, $half_steps, true),
            ];
            $serial->posts++;
            $serial->half_posts += preg_match('/\d\.5(?!\d)/', MclTitle::number_only($row->post_title)) ? 1 : 0;
        }

        // Set serials without posts in the category yet (a new serial)
        foreach ($half_steps as $key) {
            if (!isset($serials[$key])) {
                [$tag_id, $cat_id] = explode('-', $key);
                $tag = get_term((int) $tag_id, 'post_tag');
                $serials[$key] = (object) [
                            'key' => $key,
                            'tag_name' => $tag && !is_wp_error($tag) ? MclCommaInTags::replace(wp_specialchars_decode($tag->name, ENT_QUOTES)) : "#{$tag_id}",
                            'cat_name' => get_cat_name($cat_id),
                            'posts' => 0,
                            'half_posts' => 0,
                            'checked' => true,
                ];
            }
        }

        $serials = array_filter($serials, fn($serial) => $serial->checked);
        uasort($serials, fn($a, $b) => [$b->checked, $b->half_posts, $a->tag_name] <=> [$a->checked, $a->half_posts, $b->tag_name]);

        return $serials;
    }

    /**
     * Tags of the serial categories for the select of the tab "Half steps", sorted by name
     *
     * @return object[] tag_term_id, tag_name, cats (category ids of the serial categories)
     */
    private static function get_serial_tags()
    {
        $serial_ids = MclHelpers::ids(self::get_monitored_categories_serials());
        $tags = [];

        foreach (MclData::get_data()->tags ?? [] as $tag) {
            $cats = array_values(array_intersect($tag->cats, $serial_ids));

            if (!empty($cats)) {
                $tags[] = (object) ['tag_term_id' => $tag->tag_term_id, 'tag_name' => $tag->tag_name, 'cats' => $cats];
            }
        }

        usort($tags, fn($a, $b) => strnatcasecmp($a->tag_name, $b->tag_name));

        return $tags;
    }
}
