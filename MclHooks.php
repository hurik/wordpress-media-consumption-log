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

class MclHooks
{

    /**
     * All hooks of the plugin. Only hooks which depend on the current request are added elsewhere:
     * admin_print_scripts-<page> (MclAdminHooks::admin_menu), deleted_post (MclAdminHooks::before_delete_post),
     * wp_insert_post (MclAdminHooks::load_post_new_php) and save_post while renaming
     * and repairing (MclSettings::rename_serial, MclSettings::repair_titles).
     *
     * @param string $main_file Path of media-consumption-log.php
     */
    public static function register($main_file)
    {
        register_activation_hook($main_file, ['MclAdminHooks', 'register_activation_hook']);

        // Shortcodes [mcl] and [mcl-stats]
        add_shortcode('mcl', ['MclStatus', 'build_status']);
        add_shortcode('mcl-stats', ['MclStatistics', 'build_statistics']);

        // Quick Post in the "New" menu of the admin bar (frontend and admin)
        add_action('admin_bar_menu', [self::class, 'admin_bar_menu'], 75);

        if (!is_admin()) {
            // Tags with comma ("--" in the database) and styles for the shortcodes
            add_filter('get_post_tag', ['MclCommaInTags', 'comma_tag_filter']);
            add_filter('get_terms', ['MclCommaInTags', 'comma_tags_filter']);
            add_filter('get_the_terms', ['MclCommaInTags', 'comma_tags_filter']);
            add_filter('the_posts', [self::class, 'conditionally_add_style']);

            return;
        }

        // Admin pages, settings and database table
        add_action('plugins_loaded', ['MclAdminHooks', 'update_db_check']);
        add_action('admin_init', ['MclSettings', 'register_settings']);
        add_action('admin_menu', ['MclAdminHooks', 'admin_menu']);
        add_action('admin_head', ['MclAdminHooks', 'admin_head']);

        // Keep mcl_number and the saved data up to date
        add_action('save_post', ['MclAdminHooks', 'save_post']);
        add_action('transition_post_status', ['MclAdminHooks', 'transition_post_status'], 10, 3);
        add_action('before_delete_post', ['MclAdminHooks', 'before_delete_post']);
        add_action('edit_term', ['MclAdminHooks', 'edit_term'], 10, 3);

        // Category and tag from Quick Post links in the editor
        add_action('load-post-new.php', ['MclAdminHooks', 'load_post_new_php']);
        add_action('load-post.php', ['MclAdminHooks', 'load_post_php']);

        // mcl_number column in the post list
        add_filter('manage_posts_columns', ['MclAdminHooks', 'manage_posts_columns']);
        add_action('manage_posts_custom_column', ['MclAdminHooks', 'manage_posts_custom_column'], 10, 2);

        // AJAX actions of the admin pages (js/mcl_admin.js)
        add_action('wp_ajax_mcl_complete', ['MclSerialsStatus', 'change_complete_status']);
        add_action('wp_ajax_mcl_quick_post_next', ['MclQuickPost', 'post_next']);
        add_action('wp_ajax_mcl_quick_post_new', ['MclQuickPost', 'post_new']);
        add_action('wp_ajax_mcl_rebuild_data', ['MclSettings', 'rebuild_data']);
        add_action('wp_ajax_mcl_rename_serial', ['MclSettings', 'rename_serial']);
        add_action('wp_ajax_mcl_repair_titles', ['MclSettings', 'repair_titles']);
    }

    public static function admin_bar_menu($wp_admin_bar)
    {
        if (current_user_can(MclHelpers::CAPABILITY)) {
            $wp_admin_bar->add_menu([
                'parent' => 'new-content',
                'id' => 'mcl_admin_bar_button',
                'title' => __('Quick Post', 'media-consumption-log'),
                'href' => admin_url("admin.php?page=" . MclAdminHooks::MENU_SLUG),
            ]);
        }
    }

    // Only load the styles and scripts on pages with the shortcodes
    public static function conditionally_add_style($posts)
    {
        foreach ((array) $posts as $post) {
            if (stripos($post->post_content, '[mcl]') !== false) {
                wp_enqueue_script('mcl-back-to-top', plugin_dir_url(__FILE__) . 'js/mcl_back_to_top.js', ['jquery'], MCL_VERSION);
                wp_enqueue_style('mcl-back-to-top', plugin_dir_url(__FILE__) . 'css/mcl_back_to_top.css', [], MCL_VERSION);
                wp_enqueue_style('mcl-table', plugin_dir_url(__FILE__) . 'css/mcl_table.css', [], MCL_VERSION);
            }

            if (stripos($post->post_content, '[mcl-stats]') !== false) {
                wp_enqueue_style('mcl-table', plugin_dir_url(__FILE__) . 'css/mcl_table.css', [], MCL_VERSION);
            }
        }

        return $posts;
    }
}
