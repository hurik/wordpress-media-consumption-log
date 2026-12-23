<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

// Admin menu, assets, database table, post list and editor
class MclAdmin
{

    // Admin pages and AJAX actions are only for administrators
    const CAPABILITY = 'manage_options';
    // Nonce of the AJAX requests (js/mcl_admin.js)
    const NONCE = 'mcl_admin';
    // Main menu entry, its page is Quick Post
    const MENU_SLUG = 'mcl-quick-post';
    const DB_VERSION = 2;
    const DB_VERSION_OPTION = 'mcl_db_version';

    private static $page_hooks = [];

    // Table of the serial status, also used to update older tables (dbDelta)
    public static function install(): void
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta("CREATE TABLE {$wpdb->prefix}" . MclData::STATUS_TABLE . " (
            tag_id bigint(20) unsigned NOT NULL,
            cat_id bigint(20) unsigned NOT NULL,
            status tinyint(1) NOT NULL,
            PRIMARY KEY  (tag_id,cat_id)
        ) {$wpdb->get_charset_collate()};");

        update_option(self::DB_VERSION_OPTION, self::DB_VERSION);
    }

    public static function admin_init(): void
    {
        $db_version = (int) get_option(self::DB_VERSION_OPTION);

        if ($db_version != self::DB_VERSION) {
            // Version 1 (until plugin version 1.2.0) had the table mcl_complete with the column complete
            if ($db_version == 1) {
                global $wpdb;

                $table = $wpdb->prefix . MclData::STATUS_TABLE;
                $wpdb->query("RENAME TABLE `{$wpdb->prefix}mcl_complete` TO `{$table}`");
                $wpdb->query("ALTER TABLE `{$table}` CHANGE `complete` `status` TINYINT(1) NOT NULL");
            }

            self::install();
        }

        MclSettings::register();
    }

    public static function admin_menu(): void
    {
        $pages = [
            self::MENU_SLUG => [__('Quick Post', 'media-consumption-log'), ['MclQuickPost', 'page']],
            'mcl-serials-status' => [__('Serials Status', 'media-consumption-log'), ['MclSerialsStatus', 'page']],
            'mcl-forgotten' => [__('Forgotten serials', 'media-consumption-log'), ['MclForgotten', 'page']],
            MclSettingsPage::SLUG => [__('Settings', 'media-consumption-log'), ['MclSettingsPage', 'page']],
        ];

        // Monochrome SVG (the two cards of the plugin icon), WordPress colors it like the dashicons
        $icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" fill-rule="evenodd" d="M10.5 0H17.5A2.5 2.5 0 0 1 20 2.5V12.5A2.5 2.5 0 0 1 17.5 15H13V7.5A3.5 3.5 0 0 0 9.5 4H8V2.5A2.5 2.5 0 0 1 10.5 0zM10 2h8v1h-8zM13 4h3v1h-3zM14 6h4v1h-4zM14 8h3v1h-3zM14 10h1v1h-1zM14 12h3v1h-3z"/><path fill="black" fill-rule="evenodd" d="M2.5 5H9.5A2.5 2.5 0 0 1 12 7.5V17.5A2.5 2.5 0 0 1 9.5 20H2.5A2.5 2.5 0 0 1 0 17.5V7.5A2.5 2.5 0 0 1 2.5 5zM3 7h1v1h-1zM2 8h1v1h-1zM4 8h1v1h-1zM6 8h4v1h-4zM2 9h3v1h-3zM2 10h1v1h-1zM4 10h1v1h-1zM6 10h3v1h-3zM2 11h1v1h-1zM4 11h1v1h-1zM2 13h2v1h-2zM2 14h1v1h-1zM4 14h1v1h-1zM6 14h4v1h-4zM2 15h2v1h-2zM2 16h1v1h-1zM4 16h1v1h-1zM6 16h3v1h-3zM2 17h2v1h-2z"/></svg>';
        add_menu_page('MCL', 'MCL', self::CAPABILITY, self::MENU_SLUG, '', 'data:image/svg+xml;base64,' . base64_encode($icon));

        foreach ($pages as $slug => [$title, $callback]) {
            self::$page_hooks[] = add_submenu_page(self::MENU_SLUG, "MCL - {$title}", $title, self::CAPABILITY, $slug, $callback);
        }
    }

    public static function enqueue_assets($hook): void
    {
        if (!in_array($hook, self::$page_hooks, true)) {
            return;
        }

        MclHtml::enqueue(true);
        wp_enqueue_style('mcl-admin', MCL_URL . 'css/mcl_admin.css', ['mcl'], MCL_VERSION);
        wp_enqueue_script('mcl-admin', MCL_URL . 'js/mcl_admin.js', [], MCL_VERSION, ['in_footer' => true]);
        wp_localize_script('mcl-admin', 'mclAdmin', [
            'nonce' => wp_create_nonce(self::NONCE),
            'titleEmpty' => __('Title can\'t be empty!', 'media-consumption-log'),
            'repairConfirm' => __('Repair all posts in this list?', 'media-consumption-log'),
        ]);
    }

    public static function admin_bar_menu(WP_Admin_Bar $admin_bar): void
    {
        if (current_user_can(self::CAPABILITY)) {
            $admin_bar->add_menu([
                'parent' => 'new-content',
                'id' => 'mcl_admin_bar_button',
                'title' => __('Quick Post', 'media-consumption-log'),
                'href' => admin_url('admin.php?page=' . self::MENU_SLUG),
            ]);
        }
    }

    // Column mcl_number after the title
    public static function posts_columns(array $columns): array
    {
        return array_slice($columns, 0, 2, true) + [MclData::META_KEY => MclData::META_KEY] + array_slice($columns, 2, null, true);
    }

    public static function posts_custom_column($column, $post_id): void
    {
        if ($column == MclData::META_KEY) {
            echo esc_html(get_post_meta($post_id, MclData::META_KEY, true));
        }
    }

    public static function posts_column_style(): void
    {
        echo '<style>.column-mcl_number { width: 5%; }</style>';
    }

    // The editor creates the new post (auto draft) right away, it gets the category and tag of the Quick Post link
    public static function load_post_new(): void
    {
        add_action('wp_insert_post', [self::class, 'prepare_new_post']);
    }

    public static function prepare_new_post($post_id): void
    {
        remove_action('wp_insert_post', [self::class, 'prepare_new_post']);

        // Not for pages and other post types
        if (get_post_type($post_id) != 'post') {
            return;
        }

        if (isset($_GET['category'])) {
            wp_set_post_categories($post_id, [absint($_GET['category'])]);
        }

        if (isset($_GET['tag']) && term_exists(absint($_GET['tag']), 'post_tag')) {
            wp_set_post_tags($post_id, [absint($_GET['tag'])]);
        }

        add_post_meta($post_id, MclData::META_KEY, '', true);
    }

    // The block editor reads and saves mcl_number with the REST API, only users who can edit the post see it there
    public static function register_meta(): void
    {
        register_post_meta('post', MclData::META_KEY, [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => ['schema' => ['type' => 'string', 'context' => ['edit']]],
        ]);
    }

    // Field mcl_number in the sidebar of the block editor
    public static function enqueue_editor_assets(): void
    {
        if (get_current_screen()->id != 'post') {
            return;
        }

        wp_enqueue_script('mcl-editor', MCL_URL . 'js/mcl_editor.js', ['wp-components', 'wp-data', 'wp-editor', 'wp-element', 'wp-plugins'], MCL_VERSION, ['in_footer' => true]);
        wp_localize_script('mcl-editor', 'mclEditor', [
            'help' => __('Number of consumed parts, empty: set automatically from the title. Only for monitored categories.', 'media-consumption-log'),
            'unclear' => self::unclear_message(),
            'categories' => array_keys(MclSettings::category_types()),
        ]);
    }

    // Hint after saving a post like "Name - S01E20 to S02E02"
    public static function unclear_message(): string
    {
        return __('The mcl_number is not clear from the title, please set it manually. Until then the post counts as 1.', 'media-consumption-log');
    }

    // Classic editor: the hint is shown as long as the published post has no mcl_number (block editor: js/mcl_editor.js)
    public static function unclear_notice(): void
    {
        $screen = get_current_screen();
        $post = get_post();

        if ($screen->id != 'post' || $screen->is_block_editor() || !$post || $post->post_status != 'publish') {
            return;
        }

        if (in_array('serial', MclSettings::post_types($post->ID), true) && get_post_meta($post->ID, MclData::META_KEY, true) === ''
            && MclTitle::mcl_number($post->post_title, MclSettings::is_half_steps_post($post->ID)) === null) {
            wp_admin_notice(esc_html(self::unclear_message()), ['type' => 'warning']);
        }
    }

    // The box "Custom Fields" of the block editor is saved after the sidebar, it would overwrite the field with the old value
    public static function hide_custom_field($protected, $meta_key): bool
    {
        if ($meta_key != MclData::META_KEY) {
            return (bool) $protected;
        }

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        return $protected || isset($_GET['meta-box-loader']) || ($screen && $screen->is_block_editor());
    }

    // WordPress hides the box "Custom Fields" until the user changes the screen options, afterwards the choice of the user counts
    public static function show_custom_fields(array $hidden, WP_Screen $screen): array
    {
        return $screen->id == 'post' ? array_values(array_diff($hidden, ['postcustom'])) : $hidden;
    }

    // Custom field mcl_number for the posts of monitored categories
    public static function load_post(): void
    {
        $post_id = absint($_GET['post'] ?? 0);

        if ($post_id && !metadata_exists('post', $post_id, MclData::META_KEY)) {
            foreach (wp_get_post_categories($post_id) as $cat_id) {
                if (MclSettings::type($cat_id) !== null) {
                    add_post_meta($post_id, MclData::META_KEY, '', true);
                    break;
                }
            }
        }
    }

    public static function check_page_permission(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'media-consumption-log'));
        }
    }

    // Every AJAX request needs the nonce and the capability of the admin pages, the answers are JSON
    public static function check_ajax_permission(): void
    {
        if (!check_ajax_referer(self::NONCE, 'nonce', false) || !current_user_can(self::CAPABILITY)) {
            wp_send_json_error(__('You do not have sufficient permissions to access this page.', 'media-consumption-log'), 403);
        }
    }

    // Start of an admin page: "Media Consumption Log - Quick Post", the page ends with </div>
    public static function page_start(string $title): void
    {
        echo '<div class="wrap">', "\n", '<h2>Media Consumption Log - ', esc_html($title), '</h2>';
    }

    public static function nothing_here(string $title): void
    {
        self::page_start($title);
        echo '<p><strong>', esc_html__('Nothing here yet!', 'media-consumption-log'), '</strong></p></div>';
    }

    // End of a page with the loading animation of the AJAX requests and the back to top button
    public static function page_end(): void
    {
        echo '<div id="mcl_loading"></div>', MclHtml::back_to_top(), '</div>';
    }
}
