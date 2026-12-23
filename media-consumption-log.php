<?php

/*
  Plugin Name: Media Consumption Log
  Plugin URI: https://github.com/hurik/wordpress-media-consumption-log
  Description: This plugin helps you to keep track of the tv shows, movies, books, comics, games and other things you are consuming.
  Version: 4.3.0
  Requires at least: 7.2
  Requires PHP: 7.4
  Author: Andreas Giemza
  Author URI: http://www.andreasgiemza.de
  License: GPLv2 or later
  License URI: https://www.gnu.org/licenses/gpl-2.0.html
  Text Domain: media-consumption-log
 */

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

define('MCL_VERSION', '4.3.0');
define('MCL_URL', plugin_dir_url(__FILE__));

// A class is loaded when it is used the first time: MclData => includes/MclData.php
spl_autoload_register(function ($class) {
    if (str_starts_with($class, 'Mcl') && is_file($file = __DIR__ . "/includes/{$class}.php")) {
        require $file;
    }
});

register_activation_hook(__FILE__, ['MclAdmin', 'install']);

add_shortcode('mcl', ['MclStatus', 'shortcode']);
add_shortcode('mcl-stats', ['MclStatistics', 'shortcode']);

// Quick Post in the "New" menu of the admin bar (frontend and admin)
add_action('admin_bar_menu', ['MclAdmin', 'admin_bar_menu'], 75);

// Field mcl_number in the block editor
add_action('init', ['MclAdmin', 'register_meta']);
add_action('enqueue_block_editor_assets', ['MclAdmin', 'enqueue_editor_assets']);

// mcl_number and the saved data follow every change of the posts, also from the block editor (REST API) and cron.
// Not save_post: the block editor saves the categories, tags and mcl_number after it.
add_action('wp_after_insert_post', ['MclData', 'save_post'], 10, 2);
add_action('transition_post_status', ['MclData', 'transition_post_status'], 10, 3);
add_action('before_delete_post', ['MclData', 'before_delete_post']);
add_action('edited_term', ['MclData', 'term_changed'], 10, 3);
add_action('delete_term', ['MclData', 'term_changed'], 10, 3);

if (!is_admin()) {
    // Tags can't contain commas, so "--" in the tag name is shown as ", "
    add_filter('get_post_tag', ['MclCommaInTags', 'tag']);
    add_filter('get_terms', ['MclCommaInTags', 'tags']);
    add_filter('get_the_terms', ['MclCommaInTags', 'tags']);

    // Styles of the shortcodes in the head, when the page contains them
    add_action('wp_enqueue_scripts', ['MclHtml', 'enqueue_for_main_query']);
} else {
    add_action('admin_init', ['MclAdmin', 'admin_init']);
    add_action('admin_menu', ['MclAdmin', 'admin_menu']);
    add_action('admin_enqueue_scripts', ['MclAdmin', 'enqueue_assets']);

    // mcl_number column in the post list
    add_filter('manage_post_posts_columns', ['MclAdmin', 'posts_columns']);
    add_action('manage_post_posts_custom_column', ['MclAdmin', 'posts_custom_column'], 10, 2);
    add_action('admin_head-edit.php', ['MclAdmin', 'posts_column_style']);

    // Category and tag of the Quick Post links, mcl_number field in the editor
    add_action('load-post-new.php', ['MclAdmin', 'load_post_new']);
    add_action('load-post.php', ['MclAdmin', 'load_post']);

    // Block editor: mcl_number only in the sidebar, not in the box "Custom Fields"
    add_filter('is_protected_meta', ['MclAdmin', 'hide_custom_field'], 10, 2);

    // Classic editor: the box "Custom Fields" with mcl_number is visible by default
    add_filter('default_hidden_meta_boxes', ['MclAdmin', 'show_custom_fields'], 10, 2);
    add_action('admin_notices', ['MclAdmin', 'unclear_notice']);

    // AJAX actions of the admin pages (js/mcl_admin.js)
    add_action('wp_ajax_mcl_quick_post_next', ['MclQuickPost', 'ajax_next']);
    add_action('wp_ajax_mcl_quick_post_new', ['MclQuickPost', 'ajax_new']);
    add_action('wp_ajax_mcl_complete', ['MclSerialsStatus', 'ajax_change_status']);
    add_action('wp_ajax_mcl_rebuild_data', ['MclSettingsPage', 'ajax_rebuild']);
    add_action('wp_ajax_mcl_repair_posts', ['MclSettingsPage', 'ajax_repair_posts']);
    add_action('wp_ajax_mcl_fix_mcl_number', ['MclSettingsPage', 'ajax_fix_mcl_number']);
}
