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

// Callbacks of the admin hooks, registered in MclHooks::register()
class MclAdminHooks
{

    // Main menu entry, its page is Quick Post
    const MENU_SLUG = 'mcl-quick-post';
    // Version of the table MclSerialsStatus::TABLE
    const DB_VERSION_OPTION = 'mcl_db_version';

    // Add the mcl_number column after the title
    public static function manage_posts_columns($columns)
    {
        return array_slice($columns, 0, 2, true) + [MclNumber::META_KEY => MclNumber::META_KEY] + array_slice($columns, 2, null, true);
    }

    public static function manage_posts_custom_column($column_name, $post_id)
    {
        if ($column_name == MclNumber::META_KEY) {
            echo esc_html(get_post_meta($post_id, MclNumber::META_KEY, true));
        }
    }

    public static function admin_head()
    {
        echo '<style type="text/css">.column-mcl_number { width: 5%; }</style>';
    }

    public static function update_db_check()
    {
        global $wpdb;

        // Update DB from version 1 to 2
        if (get_option(self::DB_VERSION_OPTION) == 1) {
            $wpdb->query("RENAME TABLE `{$wpdb->prefix}mcl_complete` TO `{$wpdb->prefix}" . MclSerialsStatus::TABLE . "`");
            $wpdb->query("ALTER TABLE `{$wpdb->prefix}" . MclSerialsStatus::TABLE . "` CHANGE `complete` `status` TINYINT(1) NOT NULL");
            update_option(self::DB_VERSION_OPTION, 2);
        }
    }

    public static function admin_menu()
    {
        $pages = [
            self::MENU_SLUG => [__('Quick Post', 'media-consumption-log'), ['MclQuickPost', 'create_page']],
            'mcl-serials-status' => [__('Serials Status', 'media-consumption-log'), ['MclSerialsStatus', 'create_page']],
            'mcl-forgotten' => [__('Forgotten serials', 'media-consumption-log'), ['MclForgotten', 'create_page']],
            'mcl-settings' => [__('Settings', 'media-consumption-log'), ['MclSettings', 'create_page']],
        ];

        add_menu_page('MCL', 'MCL', MclHelpers::CAPABILITY, self::MENU_SLUG);

        foreach ($pages as $slug => $page) {
            $page_hook = add_submenu_page(self::MENU_SLUG, 'MCL - ' . $page[0], $page[0], MclHelpers::CAPABILITY, $slug, $page[1]);
            add_action('admin_print_scripts-' . $page_hook, [self::class, 'enqueue_scripts_and_styles']);
        }
    }

    public static function enqueue_scripts_and_styles()
    {
        wp_enqueue_script('mcl_admin_js', plugin_dir_url(__FILE__) . 'js/mcl_admin.js', ['jquery'], MCL_VERSION);
        wp_localize_script('mcl_admin_js', 'mcl_js_strings', [
            'title_empty_error' => __('Title can\'t be empty!', 'media-consumption-log'),
            'repair_titles_confirm' => __('Repair the titles of all posts in this list?', 'media-consumption-log'),
            'nonce' => wp_create_nonce(MclHelpers::NONCE_ACTION),
        ]);
        wp_enqueue_style('mcl_admin_css', plugin_dir_url(__FILE__) . 'css/mcl_admin.css', [], MCL_VERSION);
        wp_enqueue_script('mcl-back-to-top', plugin_dir_url(__FILE__) . 'js/mcl_back_to_top.js', ['jquery'], MCL_VERSION);
        wp_enqueue_style('mcl-back-to-top', plugin_dir_url(__FILE__) . 'css/mcl_back_to_top.css', [], MCL_VERSION);
    }

    // First category of the post, when it is monitored
    private static function is_monitored_post($post_id)
    {
        $cats = get_the_category($post_id);

        return !empty($cats) && MclHelpers::is_monitored_category($cats[0]->term_id);
    }

    public static function save_post($post_id)
    {
        $cats = get_the_category($post_id);

        if (empty($cats)) {
            return;
        }

        if (!MclHelpers::is_monitored_category($cats[0]->term_id)) {
            delete_post_meta($post_id, MclNumber::META_KEY);
            return;
        }

        MclNumber::check_mcl_number_after_saving($post_id);

        if (get_post_status($post_id) == 'publish') {
            MclData::update_data();
        }
    }

    // Rebuild when a published post is unpublished
    public static function transition_post_status($new_status, $old_status, $post)
    {
        if ($old_status == 'publish' && $new_status != 'publish' && self::is_monitored_post($post->ID)) {
            MclData::update_data();
        }
    }

    // Rebuild after a monitored post was deleted
    public static function before_delete_post($post_id)
    {
        if (self::is_monitored_post($post_id)) {
            add_action('deleted_post', ['MclData', 'update_data']);
        }
    }

    public static function edit_term($term_id, $tt_id, $taxonomy)
    {
        // Rebuild data to updated changed category in mcl_data
        if ($taxonomy == "category" && MclHelpers::is_monitored_category($term_id)) {
            MclData::update_data();
        }
    }

    public static function load_post_new_php()
    {
        add_action('wp_insert_post', [self::class, 'load_post_new_php_to_wp_insert_post']);
    }

    // Set category and tag in a new post (links of Quick Post) and add the mcl_number field
    public static function load_post_new_php_to_wp_insert_post($post_id)
    {
        if (isset($_REQUEST['category'])) {
            wp_set_post_categories($post_id, [absint($_REQUEST['category'])]);
        }

        if (isset($_REQUEST['tag']) && ($tag = get_tag(absint($_REQUEST['tag'])))) {
            wp_set_post_tags($post_id, $tag->name);
        }

        MclNumber::add_default_custom_field($post_id);
    }

    // Add the mcl_number field to posts of monitored categories
    public static function load_post_php()
    {
        $post_id = absint($_GET['post'] ?? 0);

        if ($post_id && empty(get_post_meta($post_id, MclNumber::META_KEY))) {
            foreach (get_the_category($post_id) as $category) {
                if (MclHelpers::is_monitored_category($category->term_id)) {
                    MclNumber::add_default_custom_field($post_id);
                    break;
                }
            }
        }
    }

    public static function register_activation_hook()
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta("CREATE TABLE {$wpdb->prefix}" . MclSerialsStatus::TABLE . " (
            tag_id bigint(20) unsigned NOT NULL,
            cat_id bigint(20) unsigned NOT NULL,
            status tinyint(1) NOT NULL,
            PRIMARY KEY  (tag_id,cat_id)
        ) {$wpdb->get_charset_collate()};");

        add_option(self::DB_VERSION_OPTION, 2);
    }
}
