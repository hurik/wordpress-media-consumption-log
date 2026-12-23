<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

// Admin page Settings with the tabs General settings, Units, Half steps, Post check and Tools
class MclSettingsPage
{

    const SLUG = 'mcl-settings';

    public static function page(): void
    {
        MclAdmin::check_page_permission();

        // Monitored categories and keywords change the data
        if (($_GET['settings-updated'] ?? '') == 'true') {
            MclData::invalidate();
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

        MclAdmin::page_start(__('Settings', 'media-consumption-log'));
        // "Settings saved.", WordPress only shows it on its own settings pages
        settings_errors();
        ?>
        <nav class="nav-tab-wrapper">
            <?php foreach ($tabs as $key => $label) { ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=' . self::SLUG . '&tab=' . $key)); ?>" class="nav-tab<?php echo $key == $tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html($label); ?></a>
            <?php } ?>
        </nav>
        <h2 class="mcl_css_tab_title"><?php echo esc_html($tabs[$tab]); ?></h2>
        <?php
        call_user_func([self::class, 'tab_' . str_replace('-', '_', $tab)]);
        MclAdmin::page_end();
    }

    private static function tab_general(): void
    {
        $defaults = MclSettings::defaults();
        $default = fn($name) => ' ' . $defaults[$name];
        $value = fn($name) => is_int($defaults[$name]) ? MclSettings::count($name) : (is_float($defaults[$name]) ? MclSettings::number($name) : trim(MclSettings::text($name)));
        $sections = [
            __('Monitored categories', 'media-consumption-log') => [
                'monitored_categories_serials' => [__('Serials', 'media-consumption-log'), __('IDs of the categories which have episodes or chapters. These categories will be visible in the Statistics, Status, Quick Post and Serials Status. Example: 2,4,43,50,187,204,548,727', 'media-consumption-log')],
                'monitored_categories_recurring' => [__('Recurring', 'media-consumption-log'), __('IDs of the categories which have recurring things but no numbering. These categories will be visible in the Statistics, Status and Quick Post, but not in Serials Status. Example: 1012', 'media-consumption-log')],
                'monitored_categories_non_serials' => [__('Non serials', 'media-consumption-log'), __('IDs of the categories which are visible in Statistics and Status, but not in Quick Post and Serials Status. Example: 45,75,284,873', 'media-consumption-log')],
            ],
            __('Statistics', 'media-consumption-log') => [
                'statistics_daily_count' => [__('Daily statistics size', 'media-consumption-log'), __('Please insert the number of days the daily statistic should cover. If you insert 0 the days since the first post will be covered. <strong>Attention:</strong> The graph can get really big! Default:', 'media-consumption-log') . $default('statistics_daily_count')],
                'statistics_daily_date_format' => [__('Daily date format', 'media-consumption-log'), __('Format for dates on the daily statistics page. Default:', 'media-consumption-log') . $default('statistics_daily_date_format')],
                'statistics_monthly_count' => [__('Monthly statistics size', 'media-consumption-log'), __('Please insert the number of months the statistic should cover. If you insert 0 the months since the first post will be covered. Default:', 'media-consumption-log') . $default('statistics_monthly_count')],
                'statistics_monthly_date_format' => [__('Monthly date format', 'media-consumption-log'), __('Format for dates on the monthly statistics page. Default:', 'media-consumption-log') . $default('statistics_monthly_date_format')],
                'statistics_yearly_count' => [__('Yearly statistics size', 'media-consumption-log'), __('Please insert the number of years the statistic should cover. If you insert 0 the years since the first post will be covered. Default:', 'media-consumption-log') . $default('statistics_yearly_count')],
                'statistics_average_consumption_development_max_delta' => [__('Average consumption development max delta', 'media-consumption-log'), __('When you start to track your consumption, there could be big fluctuations of the average consumption development. So with this option you can restrict the max y-value, the max delta is added to the last value. When you enter 0 the chart shows all data. Default:', 'media-consumption-log') . $default('statistics_average_consumption_development_max_delta')],
                'statistics_most_consumed_count' => [__('Most consumed count', 'media-consumption-log'), __('Number of entries in the most consumed statistic. Default:', 'media-consumption-log') . $default('statistics_most_consumed_count')],
            ],
            __('Forgotten serials', 'media-consumption-log') => [
                'forgotten_min_days' => [__('Minimal count of days', 'media-consumption-log'), __('Minimal number of days the last post of a serial must be old to be shown in Forgotten serials. Default:', 'media-consumption-log') . $default('forgotten_min_days')],
            ],
            __('Other settings', 'media-consumption-log') => [
                'other_separator' => [__('Separator', 'media-consumption-log'), __('Define a separator which separates the title from the episode/chapter number. Spaces are added on both sides. Default:', 'media-consumption-log') . $default('other_separator')],
                'other_and' => [__('mcl_number "and"', 'media-consumption-log'), __('When the keyword is in the episode/chapter number the mcl_number will be set to 2. Spaces are added on both sides. Default:', 'media-consumption-log') . $default('other_and')],
                'other_to' => [__('mcl_number "to"', 'media-consumption-log'), __('When the keyword is in the episode/chapter number the mcl_number will be set to last number - first number + 1. Spaces are added on both sides. Default:', 'media-consumption-log') . $default('other_to')],
            ],
        ];
        $categories = array_map(fn($category) => "{$category->name} ({$category->term_id})", get_categories(['hide_empty' => 0]));
        ?>
        <form method="post" action="options.php">
            <?php settings_fields(MclSettings::GROUP); ?>
            <?php foreach ($sections as $section => $fields) { ?>
                <h3><?php echo esc_html($section); ?></h3>
                <?php if ($section == __('Other settings', 'media-consumption-log')) { ?>
                    <p class="description"><?php echo wp_kses_post(__('<strong>Attention:</strong> These settings should not be changed after using the plugin for some time! They should only be altered after the installation.', 'media-consumption-log')); ?></p>
                <?php } ?>
                <table class="form-table">
                    <?php foreach ($fields as $name => [$label, $description]) { ?>
                        <?php self::input_row(MclSettings::PREFIX . $name, $label, isset($defaults[$name]) ? $value($name) : get_option(MclSettings::PREFIX . $name), $description); ?>
                    <?php } ?>
                    <?php if ($section == __('Monitored categories', 'media-consumption-log')) { ?>
                        <tr>
                            <th scope="row"><?php esc_html_e('IDs of the categories:', 'media-consumption-log'); ?></th>
                            <td><?php echo esc_html(MclHtml::enumeration($categories)); ?></td>
                        </tr>
                    <?php } ?>
                </table>
            <?php } ?>
            <?php submit_button(); ?>
        </form>
        <?php
    }

    private static function input_row(string $option, string $label, $value, ?string $description = null): void
    {
        ?>
        <tr>
            <th scope="row"><label for="<?php echo esc_attr($option); ?>"><?php echo esc_html($label); ?></label></th>
            <td>
                <input type="text" id="<?php echo esc_attr($option); ?>" name="<?php echo esc_attr($option); ?>" value="<?php echo esc_attr($value); ?>" class="large-text">
                <?php if ($description !== null) { ?><p class="description"><?php echo wp_kses_post($description); ?></p><?php } ?>
            </td>
        </tr>
        <?php
    }

    private static function tab_units(): void
    {
        $categories = MclSettings::categories('serial', 'recurring');
        ?>
        <p class="description"><?php esc_html_e('Please define the units of the serial categories.', 'media-consumption-log'); ?></p>
        <form method="post" action="options.php">
            <?php settings_fields(MclSettings::UNITS_GROUP); ?>
            <table class="form-table">
                <?php if (empty($categories)) { ?>
                    <tr><th scope="row"><?php esc_html_e('No monitored serial category!', 'media-consumption-log'); ?></th></tr>
                <?php } ?>
                <?php foreach ($categories as $category) { ?>
                    <?php self::input_row(MclSettings::UNIT_PREFIX . $category->term_id, $category->name, MclSettings::unit($category->term_id, $category->name)); ?>
                <?php } ?>
            </table>
            <?php if (!empty($categories)) { ?>
                <?php submit_button(); ?>
            <?php } ?>
        </form>
        <?php
    }

    private static function tab_half_steps(): void
    {
        $name = MclSettings::HALF_STEPS;
        $serials = self::half_step_serials();
        $categories = MclSettings::categories('serial');
        $tags = self::serial_tags();
        $and = MclSettings::keyword('other_and');
        $to = MclSettings::keyword('other_to');
        ?>
        <p class="description"><?php esc_html_e('Serials which have half steps (for example "Chapter 12.5") between the normal chapters. For these serials "to" counts every half step ("12 to 13" = 3: 12, 12.5 and 13) and Quick Post offers the next half step. The other serials only get whole numbers in Quick Post.', 'media-consumption-log'); ?></p>
        <p class="description"><?php echo esc_html(sprintf(__('Single bonus chapters of other serials can be added as list, the highest number is the last consumed: "%s" = 33.', 'media-consumption-log'), "1{$to}30, 8.5, 16.5{$and}24.5")); ?></p>

        <form method="post" action="options.php">
            <?php settings_fields(MclSettings::HALF_STEPS_GROUP); ?>
            <?php foreach ($serials as $serial) { ?>
                <input type="hidden" name="<?php echo esc_attr($name); ?>[]" value="<?php echo esc_attr($serial->key); ?>">
            <?php } ?>

            <h3><?php esc_html_e('Add serial', 'media-consumption-log'); ?></h3>
            <?php if (empty($categories)) { ?>
                <p><strong><?php esc_html_e('No monitored serial category!', 'media-consumption-log'); ?></strong></p>
            <?php } else { ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="mcl_half_steps_cat"><?php esc_html_e('Category', 'media-consumption-log'); ?></label></th>
                        <td>
                            <select id="mcl_half_steps_cat" name="<?php echo esc_attr($name); ?>[add_cat]">
                                <option value=""></option>
                                <?php foreach ($categories as $category) { ?>
                                    <option value="<?php echo esc_attr($category->term_id); ?>"><?php echo esc_html($category->name); ?></option>
                                <?php } ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="mcl_half_steps_tag"><?php esc_html_e('Serial', 'media-consumption-log'); ?></label></th>
                        <td>
                            <select id="mcl_half_steps_tag" name="<?php echo esc_attr($name); ?>[add_tag]">
                                <option value=""></option>
                                <?php foreach ($tags as $tag) { ?>
                                    <option value="<?php echo esc_attr($tag->id); ?>" data-cats="<?php echo esc_attr(implode(',', $tag->cats)); ?>"><?php echo esc_html($tag->name); ?></option>
                                <?php } ?>
                            </select>
                            <input type="submit" class="button" value="<?php esc_attr_e('Add', 'media-consumption-log'); ?>">
                            <p class="description"><?php esc_html_e('The serial needs one post in the category, so it has a tag. After that you can add it here before the first half step.', 'media-consumption-log'); ?></p>
                        </td>
                    </tr>
                </table>
            <?php } ?>

            <h3><?php esc_html_e('Serials with half steps', 'media-consumption-log'); ?></h3>
            <?php if (empty($serials)) { ?>
                <p><?php esc_html_e('No serial yet.', 'media-consumption-log'); ?></p>
            <?php } else { ?>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Serial', 'media-consumption-log'); ?></th>
                            <th><?php esc_html_e('Category', 'media-consumption-log'); ?></th>
                            <th><?php esc_html_e('Posts with half steps', 'media-consumption-log'); ?></th>
                            <th><?php esc_html_e('Posts', 'media-consumption-log'); ?></th>
                            <td></td>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($serials as $serial) { ?>
                            <tr>
                                <td><?php echo esc_html($serial->tag_name); ?></td>
                                <td><?php echo esc_html($serial->cat_name); ?></td>
                                <td><?php echo esc_html(number_format_i18n($serial->half_posts)); ?></td>
                                <td><?php echo esc_html(number_format_i18n($serial->posts)); ?></td>
                                <td class="mcl_css_half_steps_remove"><button type="submit" class="button button-small" name="<?php echo esc_attr($name); ?>[remove]" value="<?php echo esc_attr($serial->key); ?>"><?php esc_html_e('Remove', 'media-consumption-log'); ?></button></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php } ?>
        </form>
        <?php
    }

    /**
     * Serials of the tab "Half steps" with their posts and the posts with a half step ("Chapter 12.5"), most half
     * steps first
     *
     * @return object[] key ("<tag id>-<category id>"), tag_name, cat_name, posts, half_posts
     */
    private static function half_step_serials(): array
    {
        global $wpdb;

        $cat_ids = array_map(fn($category) => (int) $category->term_id, MclSettings::categories('serial'));
        $serials = [];

        if (empty($cat_ids) || empty(MclSettings::half_steps())) {
            return [];
        }

        foreach (MclSettings::half_steps() as $key) {
            [$tag_id, $cat_id] = array_map('intval', explode('-', $key));
            $tag = get_term($tag_id, 'post_tag');
            $serials[$key] = (object) [
                'key' => $key,
                'tag_name' => $tag instanceof WP_Term ? MclData::tag_name($tag->name) : "#{$tag_id}",
                'cat_name' => get_cat_name($cat_id),
                'posts' => 0,
                'half_posts' => 0,
            ];
        }

        // Only the posts of the set tags
        $tag_ids = implode(',', array_map(fn($key) => (int) $key, array_keys($serials)));
        $rows = $wpdb->get_results("
            SELECT p.post_title, cat_tt.term_id AS cat_id, tag_tt.term_id AS tag_id
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->term_relationships} cat_tr ON cat_tr.object_id = p.ID
            INNER JOIN {$wpdb->term_taxonomy} cat_tt ON cat_tt.term_taxonomy_id = cat_tr.term_taxonomy_id
                                                    AND cat_tt.taxonomy = 'category'
                                                    AND cat_tt.term_id IN (" . implode(',', $cat_ids) . ")
            INNER JOIN {$wpdb->term_relationships} tag_tr ON tag_tr.object_id = p.ID
            INNER JOIN {$wpdb->term_taxonomy} tag_tt ON tag_tt.term_taxonomy_id = tag_tr.term_taxonomy_id
                                                    AND tag_tt.taxonomy = 'post_tag'
                                                    AND tag_tt.term_id IN ({$tag_ids})
            WHERE p.post_type = 'post'
              AND p.post_status = 'publish'
        ");

        foreach ($rows as $row) {
            $serial = $serials["{$row->tag_id}-{$row->cat_id}"] ?? null;

            if ($serial) {
                $serial->posts++;
                $serial->half_posts += preg_match('/\d\.5(?!\d)/', MclTitle::number_only($row->post_title));
            }
        }

        uasort($serials, fn($a, $b) => [$b->half_posts, $a->tag_name] <=> [$a->half_posts, $b->tag_name]);

        return $serials;
    }

    /**
     * Tags of the serial categories for the select of the tab "Half steps", sorted by name
     *
     * @return object[] id, name, cats (IDs of their serial categories)
     */
    private static function serial_tags(): array
    {
        $serial_ids = array_keys(array_filter(MclSettings::category_types(), fn($type) => $type == 'serial'));
        $tags = [];

        foreach (MclData::get()->tags as $id => $tag) {
            $cats = array_values(array_intersect(array_keys($tag->cats), $serial_ids));

            if (!empty($cats)) {
                $tags[] = (object) ['id' => $id, 'name' => $tag->name, 'cats' => $cats];
            }
        }

        usort($tags, fn($a, $b) => strnatcasecmp($a->name, $b->name));

        return $tags;
    }

    private static function tab_post_check(): void
    {
        $post_check = MclPostCheck::run();
        $parts = [
            'repairable' => [__('Automatically repairable', 'media-consumption-log'), null],
            'manual' => [__('Repair manually', 'media-consumption-log'), __('Open the post with its link and correct the title, the tags or the categories.', 'media-consumption-log')],
            'check' => [__('To check', 'media-consumption-log'), __('These posts can be correct (for example extra chapters within "to"), but are worth a look. A mcl_number of 0 is not listed, it hides a post from the statistics.', 'media-consumption-log')],
        ];
        ?>
        <p class="description"><?php echo esc_html(sprintf(__('Checks the posts of the monitored categories: every post needs an mcl_number, and the titles in the serial categories must follow the scheme "Tag%sChapter 12". Titles without number at the end (e.g. "Complete") are not reported.', 'media-consumption-log'), MclSettings::keyword('other_separator'))); ?></p>
        <p class="description"><?php esc_html_e('To rename a serial, rename its tag (Posts > Tags) and repair the titles here.', 'media-consumption-log'); ?></p>
        <?php foreach ($parts as $part => [$title, $description]) { ?>
            <h3><?php echo esc_html($title); ?></h3>
            <?php if ($description) { ?><p class="description"><?php echo esc_html($description); ?></p><?php } ?>
            <?php foreach ($post_check[$part] as $group => $content) { ?>
                <?php self::post_check_group($part, $group, $content['label'], $content['posts']); ?>
            <?php } ?>
        <?php } ?>
        <?php
    }

    // Group of the post check: posts and repair button (when repairable), both only shown when the group is opened
    private static function post_check_group(string $part, string $group, string $label, array $posts): void
    {
        if (empty($posts)) {
            echo '<div class="mcl_css_post_check_group mcl_css_post_check_empty"><span class="dashicons dashicons-yes"></span> ', esc_html($label), ' (0)</div>';
            return;
        }

        $repairable = $part == 'repairable';
        $is_mcl_number = $group == 'mcl_number';
        $date_format = MclSettings::text('statistics_daily_date_format');
        ?>
        <div class="mcl_css_post_check_group">
            <details>
                <summary><strong><?php echo esc_html($label); ?></strong> (<?php echo count($posts); ?>)</summary>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Post', 'media-consumption-log'); ?></th>
                            <th><?php esc_html_e('Date', 'media-consumption-log'); ?></th>
                            <th><?php esc_html_e('Tag', 'media-consumption-log'); ?></th>
                            <th><?php esc_html_e('Category', 'media-consumption-log'); ?></th>
                            <?php if ($is_mcl_number || $part == 'check') { ?>
                                <th><?php esc_html_e('mcl_number', 'media-consumption-log'); ?></th>
                            <?php } ?>
                            <?php if ($repairable) { ?>
                                <th><?php echo $is_mcl_number ? esc_html__('New mcl_number', 'media-consumption-log') : esc_html__('After repair', 'media-consumption-log'); ?></th>
                            <?php } elseif ($part == 'check') { ?>
                                <th><?php esc_html_e('From the title', 'media-consumption-log'); ?></th>
                                <th></th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post) { ?>
                            <tr>
                                <td><?php edit_post_link(esc_html($post->post_title === trim($post->post_title) ? $post->post_title : '"' . $post->post_title . '"'), '', '', $post->ID); ?></td>
                                <td nowrap><?php echo esc_html(mysql2date($date_format, $post->post_date)); ?></td>
                                <td><?php echo esc_html(implode(', ', $post->tag_names)); ?></td>
                                <td><?php echo esc_html(implode(', ', $post->cat_names)); ?></td>
                                <?php if ($is_mcl_number && $part != 'check') { ?>
                                    <td><?php echo $post->mcl_number === null ? '&ndash;' : esc_html('"' . $post->mcl_number . '"'); ?></td>
                                <?php } elseif ($part == 'check') { ?>
                                    <td><?php echo esc_html($post->mcl_number); ?></td>
                                <?php } ?>
                                <?php if ($repairable) { ?>
                                    <td><?php echo esc_html($post->new_value); ?></td>
                                <?php } elseif ($part == 'check') { ?>
                                    <td><?php echo $post->new_value === null ? '&ndash;' : esc_html($post->new_value); ?></td>
                                    <td><?php if ($post->new_value !== null) { ?><button type="button" class="button button-small mcl_css_fix_mcl_number" data-group="<?php echo esc_attr($group); ?>" data-post="<?php echo (int) $post->ID; ?>"><?php echo esc_html(sprintf(__('Set to %s', 'media-consumption-log'), $post->new_value)); ?></button><?php } ?></td>
                                <?php } ?>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
                <?php if ($repairable) { ?>
                    <button type="button" class="button mcl_css_repair_posts" data-group="<?php echo esc_attr($group); ?>"><?php echo esc_html(sprintf(__('Repair all (%s)', 'media-consumption-log'), count($posts))); ?></button>
                <?php } ?>
            </details>
        </div>
        <?php
    }

    private static function tab_tools(): void
    {
        ?>
        <h3><?php esc_html_e('Rebuild data', 'media-consumption-log'); ?></h3>
        <p class="description"><?php esc_html_e('Builds the saved data of the statistics, status and Quick Post again from the posts. Normally this happens automatically, it is only needed after changes directly in the database.', 'media-consumption-log'); ?></p>
        <p><button type="button" class="button button-primary mcl_css_rebuild_data"><?php esc_html_e('Now!', 'media-consumption-log'); ?></button></p>
        <div id="mcl_rebuild_result"></div>
        <?php
    }

    // AJAX: rebuilds the data, answers with the measurements for the tab "Tools"
    public static function ajax_rebuild(): void
    {
        global $wpdb;

        MclAdmin::check_ajax_permission();

        // Peak of the rebuild only, not of the whole request (PHP 8.2 or newer)
        $peak_reset = function_exists('memory_reset_peak_usage');

        if ($peak_reset) {
            memory_reset_peak_usage();
        }

        $queries = get_num_queries();
        $memory = memory_get_usage();
        $usage = function_exists('getrusage') ? getrusage() : null;
        $start = microtime(true);

        $data = MclData::rebuild();

        $seconds = microtime(true) - $start;
        $peak = memory_get_peak_usage();
        $cpu = fn($u, $type) => $u["ru_{$type}.tv_sec"] + $u["ru_{$type}.tv_usec"] / 1000000;
        $cpu_time = $usage ? self::seconds($cpu(getrusage(), 'utime') - $cpu($usage, 'utime')) . ' / ' . self::seconds($cpu(getrusage(), 'stime') - $cpu($usage, 'stime')) : '–';
        $build = MclData::measurements();
        $limit = wp_convert_hr_to_bytes(WP_MEMORY_LIMIT);
        $php_limit = ini_get('memory_limit');
        $max_execution_time = ini_get('max_execution_time');

        ob_start();
        $sections = [
            __('Duration', 'media-consumption-log') => [
                __('Total', 'media-consumption-log') => self::seconds($seconds),
                __('Read posts from the database', 'media-consumption-log') => self::seconds($build['query_seconds']),
                __('Calculate the data', 'media-consumption-log') => self::seconds($build['build_seconds'] - $build['query_seconds']),
                __('Save the data', 'media-consumption-log') => self::seconds($build['save_seconds']),
            ],
            __('Data', 'media-consumption-log') => [
                __('Posts read from the database', 'media-consumption-log') => number_format_i18n($build['rows']),
                __('Monitored categories', 'media-consumption-log') => number_format_i18n(count($data->categories)),
                __('Tags', 'media-consumption-log') => number_format_i18n(count($data->tags)),
                __('Size of the saved data', 'media-consumption-log') => size_format($build['size'], 2),
            ],
            __('Database', 'media-consumption-log') => [
                __('Queries', 'media-consumption-log') => number_format_i18n(get_num_queries() - $queries),
                __('Server', 'media-consumption-log') => $wpdb->db_server_info(),
            ],
            'PHP' => [
                __('Memory before / after', 'media-consumption-log') => size_format($memory, 2) . ' / ' . size_format(memory_get_usage(), 2),
                ($peak_reset ? __('Peak memory of the rebuild', 'media-consumption-log') : __('Peak memory of the request', 'media-consumption-log')) => sprintf(__('%1$s of %2$s (%3$s%%)', 'media-consumption-log'), size_format($peak, 2), size_format($limit, 2), round($peak / $limit * 100)),
                __('Memory limit (WordPress / PHP)', 'media-consumption-log') => size_format($limit) . ' / ' . ($php_limit == -1 ? __('unlimited', 'media-consumption-log') : $php_limit),
                __('CPU time (user / system)', 'media-consumption-log') => $cpu_time,
                __('Version', 'media-consumption-log') => PHP_VERSION . (function_exists('opcache_get_status') && (opcache_get_status(false)['opcache_enabled'] ?? false) ? ', OPcache' : ''),
                __('Max execution time', 'media-consumption-log') => $max_execution_time == 0 ? __('unlimited', 'media-consumption-log') : self::seconds($max_execution_time),
            ],
        ];
        ?>
        <div class="notice notice-success inline"><p><?php esc_html_e('Rebuilding data done!', 'media-consumption-log'); ?></p></div>
        <table class="widefat striped mcl_css_rebuild_result">
            <?php foreach ($sections as $section => $rows) { ?>
                <tbody>
                    <tr><th colspan="2"><strong><?php echo esc_html($section); ?></strong></th></tr>
                    <?php foreach ($rows as $label => $value) { ?>
                        <tr><td><?php echo esc_html($label); ?></td><td><?php echo esc_html($value); ?></td></tr>
                    <?php } ?>
                </tbody>
            <?php } ?>
        </table>
        <?php
        wp_send_json_success(ob_get_clean());
    }

    private static function seconds($seconds): string
    {
        return sprintf(__('%s seconds', 'media-consumption-log'), number_format_i18n((float) $seconds, 3));
    }

    // AJAX: repairs all posts of one group of the post check: spaces, name, case (title) or mcl_number
    public static function ajax_repair_posts(): void
    {
        MclAdmin::check_ajax_permission();

        $group = sanitize_key(wp_unslash($_POST['group'] ?? ''));

        if (!in_array($group, ['spaces', 'name', 'case', 'mcl_number'], true)) {
            wp_send_json_error(__("This error can't be repaired automatically!", 'media-consumption-log'));
        }

        // Checked again, the page could be outdated. The data is rebuilt once at the end, the slugs stay.
        $count = 0;

        foreach (MclPostCheck::run()['repairable'][$group]['posts'] as $post) {
            if ($group == 'mcl_number') {
                update_post_meta($post->ID, MclData::META_KEY, $post->new_value);
                $count++;
            } elseif ($post->new_value !== $post->post_title) {
                wp_update_post(wp_slash(['ID' => $post->ID, 'post_title' => $post->new_value]));
                $count++;
            }
        }

        MclData::rebuild();

        wp_send_json_success(sprintf(__('%s posts repaired.', 'media-consumption-log'), $count));
    }

    // AJAX: sets the mcl_number of one post of "To check" to the value from the title (or 1 for non serials)
    public static function ajax_fix_mcl_number(): void
    {
        MclAdmin::check_ajax_permission();

        $group = sanitize_key(wp_unslash($_POST['group'] ?? ''));
        $post_id = absint($_POST['post_id'] ?? 0);

        // Checked again, the post could have been changed since the page was loaded
        $posts = array_filter(MclPostCheck::run()['check'][$group]['posts'] ?? [], fn($post) => $post->ID == $post_id && $post->new_value !== null);

        if (empty($posts)) {
            wp_send_json_error(__('This post was changed in the meantime, please load the page again.', 'media-consumption-log'), 409);
        }

        $post = reset($posts);

        update_post_meta($post->ID, MclData::META_KEY, $post->new_value);
        MclData::rebuild();

        wp_send_json_success(sprintf(__('Set to %s', 'media-consumption-log'), $post->new_value));
    }
}
