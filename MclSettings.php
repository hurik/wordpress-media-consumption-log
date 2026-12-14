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
    const default_statistics_daily_count = 31;
    const default_statistics_monthly_count = 12;
    const default_statistics_yearly_count = 0;
    const default_statistics_average_consumption_development_max_delta = 5;
    const default_statistics_most_consumed_count = 10;
    const default_forgotten_min_days = 91;
    const default_other_separator = "-";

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
        return self::get_count(self::SETTING_STATISTICS_DAILY_COUNT, self::default_statistics_daily_count);
    }

    public static function get_statistics_daily_date_format()
    {
        return self::get_text(self::SETTING_STATISTICS_DAILY_DATE_FORMAT, __('Y-m-d', 'media-consumption-log'));
    }

    public static function get_statistics_monthly_count()
    {
        return self::get_count(self::SETTING_STATISTICS_MONTHLY_COUNT, self::default_statistics_monthly_count);
    }

    public static function get_statistics_monthly_date_format()
    {
        return self::get_text(self::SETTING_STATISTICS_MONTHLY_DATE_FORMAT, __('Y-m', 'media-consumption-log'));
    }

    public static function get_statistics_yearly_count()
    {
        return self::get_count(self::SETTING_STATISTICS_YEARLY_COUNT, self::default_statistics_yearly_count);
    }

    public static function get_statistics_average_consumption_development_max_delta()
    {
        $value = get_option(self::SETTING_STATISTICS_AVERAGE_CONSUMPTION_DEVELOPMENT_MAX_DELTA);

        return (is_numeric($value) && $value >= 0) ? $value : self::default_statistics_average_consumption_development_max_delta;
    }

    public static function get_statistics_most_consumed_count()
    {
        return self::get_count(self::SETTING_STATISTICS_MOST_CONSUMED_COUNT, self::default_statistics_most_consumed_count);
    }

    public static function get_forgotten_min_days()
    {
        return self::get_count(self::SETTING_FORGOTTEN_MIN_DAYS, self::default_forgotten_min_days);
    }

    public static function get_other_separator()
    {
        return self::get_keyword(self::SETTING_OTHER_SEPARATOR, self::default_other_separator);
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
                'post_title' => str_replace(wp_specialchars_decode($tag->name) . self::get_other_separator(), $new_name . self::get_other_separator(), $post->post_title),
                'post_name' => '',
            ]));
        }

        add_action('save_post', ['MclAdminHooks', 'save_post']);

        // Rename the tag and also update the slug
        wp_update_term($tag->term_id, 'post_tag', wp_slash(['name' => $new_name, 'slug' => '']));

        MclData::update_data();

        wp_die(sprintf(__("Renamed \"%s\" to \"%s\"!\n%s post titles changed.", 'media-consumption-log'), $old_name, $new_name, count($posts)));
    }

    private static function input_rows($rows)
    {
        foreach ($rows as $row) {
            [$option, $label, $value, $description] = $row;
            ?>
            <tr>
                <th scope="row"><?php echo esc_html($label); ?></th>
                <td><input type="text" name="<?php echo esc_attr($option); ?>" value="<?php echo esc_attr($value); ?>" style="width:100%;" />
                    <?php if ($description !== null) { ?><p class="description"><?php echo wp_kses_post($description); ?></p><?php } ?></td>
            </tr>
            <?php
        }
    }

    public static function create_page()
    {
        MclHelpers::check_page_permission();

        if (isset($_GET["settings-updated"]) && $_GET["settings-updated"] == "true") {
            MclData::update_data();
        }

        $unit_categories = self::get_unit_categories();
        ?>
        <div class="wrap">
            <h2>Media Consumption Log - <?php esc_html_e('Settings', 'media-consumption-log'); ?></h2><br />

            <table class="widefat">
                <colgroup>
                    <col width="1%">
                    <col width="99%">
                </colgroup>
                <tr>
                    <th nowrap valign="top"><strong><?php esc_html_e('Quick Navigation', 'media-consumption-log'); ?></strong></th>
                    <td><a href="#general-settings"><?php esc_html_e('General settings', 'media-consumption-log'); ?></a> | <a href="#units"><?php esc_html_e('Units', 'media-consumption-log'); ?></a> | <a href="#rebuild-data"><?php esc_html_e('Rebuild data', 'media-consumption-log'); ?></a> | <a href="#posts-without-mcl-number"><?php esc_html_e('Posts without mcl_number', 'media-consumption-log'); ?></a></td>
                </tr>
            </table>

            <h3 id="general-settings"><?php esc_html_e('General settings', 'media-consumption-log'); ?></h3><hr />
            <form method="post" action="options.php">
                <?php settings_fields(self::SETTINGS_GROUP); ?>
                <?php do_settings_sections(self::SETTINGS_GROUP); ?>

                <h3><?php esc_html_e('Monitored categories', 'media-consumption-log'); ?></h3>
                <table class="form-table">
                    <?php
                    self::input_rows(self::monitored_category_fields());
                    ?>
                    <tr>
                        <th scope="row"><?php esc_html_e('IDs of the categories:', 'media-consumption-log'); ?></th>
                        <td><?php echo esc_html(MclHelpers::build_all_categories_string(get_categories(['hide_empty' => 0]), true)); ?></td>
                    </tr>
                </table>

                <h3><?php esc_html_e('Statistics', 'media-consumption-log'); ?></h3>
                <table class="form-table">
                    <?php
                    self::input_rows(self::statistics_fields());
                    ?>
                </table>

                <h3><?php esc_html_e('Forgotten', 'media-consumption-log'); ?></h3>
                <table class="form-table">
                    <?php
                    self::input_rows(self::forgotten_fields());
                    ?>
                </table>

                <h3><?php esc_html_e('Other settings', 'media-consumption-log'); ?></h3>
                <p class="description"><?php echo wp_kses_post(__('<strong>Attention:</strong> This settings should be changed after using the plugin for some time! This should only been altered after the installation.', 'media-consumption-log')); ?></p>

                <table class="form-table">
                    <?php
                    self::input_rows(self::other_fields());
                    ?>
                </table>

                <?php submit_button(); ?>
            </form>

            <h3 id="units"><?php esc_html_e('Units', 'media-consumption-log'); ?></h3><hr />
            <p class="description"><?php esc_html_e('Please define the units of the serial categories.', 'media-consumption-log'); ?></p>

            <form method="post" action="options.php">
                <?php settings_fields(self::SETTINGS_UNITS_GROUP); ?>
                <?php do_settings_sections(self::SETTINGS_UNITS_GROUP); ?>

                <table class="form-table">
                    <?php
                    if (empty($unit_categories)) {
                        ?>
                        <tr>
                            <th scope="row"><?php esc_html_e('No monitored serial category!', 'media-consumption-log'); ?></th>
                        </tr>
                        <?php
                    }

                    self::input_rows(array_map(fn($category) => [self::SETTING_UNIT_PREFIX . $category->term_id, $category->name, self::get_unit_of_category($category), null], $unit_categories));
                    ?>
                </table>

                <?php
                if (!empty(self::get_monitored_categories_serials())) {
                    submit_button();
                }
                ?>
            </form>

            <h3 id="rebuild-data"><?php esc_html_e('Rebuild data', 'media-consumption-log'); ?></h3><hr />
            <input class="button button-primary mcl_css_rebuild_data" value="<?php esc_attr_e('Now!', 'media-consumption-log'); ?>" type="submit"><br /><br />

            <h3 id="posts-without-mcl-number"><?php esc_html_e('Posts without mcl_number', 'media-consumption-log'); ?></h3><hr />
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('Posts', 'media-consumption-log'); ?></th>
                    <td><?php self::posts_without_mcl_number_links(); ?></td>
                </tr>
            </table>

            <h3 id="rename-serial"><?php esc_html_e('Rename serial', 'media-consumption-log'); ?></h3><hr />
            <p class="description"><?php echo wp_kses_post(__('<strong>Attention:</strong> This will rename the tag and all post which have the serial name in the titel!', 'media-consumption-log')); ?></p>

            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('Current serial name', 'media-consumption-log'); ?></th>
                    <td><input type="text" id="mcl_rename_serial_current_name" style="width:100%;" /></td>
                </tr>

                <tr>
                    <th scope="row"><?php esc_html_e('New serial name', 'media-consumption-log'); ?></th>
                    <td><input type="text" id="mcl_rename_serial_new_name" style="width:100%;" /></td>
                </tr>
            </table>

            <input class="button button-primary mcl_css_rename_serial" value="<?php esc_attr_e('Rename serial', 'media-consumption-log'); ?>" type="submit"><br /><br />

            <div id="mcl_loading"></div>
        </div>
        <?php
    }

    private static function monitored_category_fields()
    {
        return [
            [self::SETTING_MONITORED_CATEGORIES_SERIAL, __('Serials', 'media-consumption-log'), self::get_monitored_categories_serials(), __('IDs of the categories which have epoisodes or chapters. This categories will be visible in the Statistics, Status, Quick Post and Serials Status. Example: 2,4,43,50,187,204,548,727', 'media-consumption-log')],
            [self::SETTING_MONITORED_CATEGORIES_RECURRING, __('Recurring', 'media-consumption-log'), self::get_monitored_categories_recurring(), __('IDs of the categories which have reacurring things but have no numbering. This categories will be visible in the Statistics, Status and Quick Post, but not in Serials Status. Example: 1012', 'media-consumption-log')],
            [self::SETTING_MONITORED_CATEGORIES_NON_SERIAL, __('Non serials', 'media-consumption-log'), self::get_monitored_categories_non_serials(), __('IDs of the categories which are visible in Statistics and Status, but not in Quick Post and Serials Status. Example: 45,75,284,873', 'media-consumption-log')],
        ];
    }

    private static function statistics_fields()
    {
        return [
            [self::SETTING_STATISTICS_DAILY_COUNT, __('Daily statistics size', 'media-consumption-log'), self::get_statistics_daily_count(), __('Please insert number of days the daily statistic should cover. If you insert 0 the days since the first post will be covered. <strong>Attention:</strong> The graph can get really big! Default:', 'media-consumption-log') . ' ' . self::default_statistics_daily_count],
            [self::SETTING_STATISTICS_DAILY_DATE_FORMAT, __('Daily date format', 'media-consumption-log'), self::get_statistics_daily_date_format(), __('Format for dates on the daily statistics page. Default:', 'media-consumption-log') . ' ' . __('Y-m-d', 'media-consumption-log')],
            [self::SETTING_STATISTICS_MONTHLY_COUNT, __('Monthly statistics size', 'media-consumption-log'), self::get_statistics_monthly_count(), __('Please insert number of months the statistic should cover. If you insert 0 the months since the first post will be covered. Default:', 'media-consumption-log') . ' ' . self::default_statistics_monthly_count],
            [self::SETTING_STATISTICS_MONTHLY_DATE_FORMAT, __('Monthly date format', 'media-consumption-log'), self::get_statistics_monthly_date_format(), __('Format for dates on the monthly statistics page. Default:', 'media-consumption-log') . ' ' . __('Y-m', 'media-consumption-log')],
            [self::SETTING_STATISTICS_YEARLY_COUNT, __('Yearly statistics size', 'media-consumption-log'), self::get_statistics_yearly_count(), __('Please insert number of years the statistic should cover. If you insert 0 the years since the first post will be covered. Default:', 'media-consumption-log') . ' ' . self::default_statistics_yearly_count],
            [self::SETTING_STATISTICS_AVERAGE_CONSUMPTION_DEVELOPMENT_MAX_DELTA, __('Average consumption development max delta', 'media-consumption-log'), self::get_statistics_average_consumption_development_max_delta(), __('When you start to track your consumption, there could be big fluctuation of the average consumption development. So with this option you can restrict the max y-value, the max delta is added to the last value. When you enter 0 Google Chart API automatically show all data. Default:', 'media-consumption-log') . ' ' . self::default_statistics_average_consumption_development_max_delta],
            [self::SETTING_STATISTICS_MOST_CONSUMED_COUNT, __('Most consumed count', 'media-consumption-log'), self::get_statistics_most_consumed_count(), __('Number of entries in the most cunsumed statistic. Default:', 'media-consumption-log') . ' ' . self::default_statistics_most_consumed_count],
        ];
    }

    private static function forgotten_fields()
    {
        return [
            [self::SETTING_FORGOTTEN_MIN_DAYS, __('Minimal count of days', 'media-consumption-log'), trim(self::get_forgotten_min_days()), __('Minimal number of days the last post of a serial must be old to be shown in forgotten. Default:', 'media-consumption-log') . ' ' . self::default_forgotten_min_days],
        ];
    }

    private static function other_fields()
    {
        return [
            [self::SETTING_OTHER_SEPARATOR, __('Separator', 'media-consumption-log'), trim(self::get_other_separator()), __('Define a seperator which separates the title from the episode/chapter number. Spaces are added on both side. Default:', 'media-consumption-log') . ' ' . self::default_other_separator],
            [self::SETTING_OTHER_AND, __('mcl_number "and"', 'media-consumption-log'), trim(self::get_other_and()), __('When the keyword is in the episode/chapter number the mcl_number will be set to 2. Spaces are added on both side. Default:', 'media-consumption-log') . ' ' . __('and', 'media-consumption-log')],
            [self::SETTING_OTHER_TO, __('mcl_number "to"', 'media-consumption-log'), trim(self::get_other_to()), __('When the keyword is in the episode/chapter number the mcl_number will be set to last number - first number + 1. Spaces are added on both side. Default:', 'media-consumption-log') . ' ' . __('to', 'media-consumption-log')],
        ];
    }

    // Edit links of the posts without mcl_number, one per line
    private static function posts_without_mcl_number_links()
    {
        $posts = self::get_posts_without_mcl_number();

        if (empty($posts)) {
            esc_html_e('Nothing found!', 'media-consumption-log');
        }

        foreach ($posts as $i => $post) {
            echo $i > 0 ? "<br />" : "";
            edit_post_link(esc_html($post->post_title), "", "", $post->ID);
        }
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
                                         AND m.meta_key = 'mcl_number'
            WHERE p.post_type = 'post'
              AND p.post_status = 'publish'
              AND (m.meta_value IS NULL OR TRIM(m.meta_value) = '')
            ORDER BY p.ID
        ");
    }
}
