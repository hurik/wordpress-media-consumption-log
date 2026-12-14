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
 * Admin page Settings (MclSettings::create_page)
 *
 * @var array[]   $fields             Inputs per section: monitored_categories, statistics, forgotten, other, units
 * @var string    $categories_string  "Name (ID), ..." of all categories
 * @var bool      $has_serials        Units can only be saved when there are serial categories
 * @var WP_Post[] $posts_without_mcl_number
 * @var array[]   $posts_with_title_errors  [error key => ['label' => string, 'posts' => [post, ...]]] (MclSettings::get_posts_with_title_errors)
 */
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
            <td><a href="#general-settings"><?php esc_html_e('General settings', 'media-consumption-log'); ?></a> | <a href="#units"><?php esc_html_e('Units', 'media-consumption-log'); ?></a> | <a href="#rebuild-data"><?php esc_html_e('Rebuild data', 'media-consumption-log'); ?></a> | <a href="#posts-without-mcl-number"><?php esc_html_e('Posts without mcl_number', 'media-consumption-log'); ?></a> | <a href="#title-errors"><?php esc_html_e('Errors in titles', 'media-consumption-log'); ?></a> | <a href="#rename-serial"><?php esc_html_e('Rename serial', 'media-consumption-log'); ?></a></td>
        </tr>
    </table>

    <h3 id="general-settings"><?php esc_html_e('General settings', 'media-consumption-log'); ?></h3><hr />
    <form method="post" action="options.php">
        <?php settings_fields(MclSettings::SETTINGS_GROUP); ?>
        <?php do_settings_sections(MclSettings::SETTINGS_GROUP); ?>

        <h3><?php esc_html_e('Monitored categories', 'media-consumption-log'); ?></h3>
        <table class="form-table">
            <?php MclHelpers::template('settings-input-rows', ['rows' => $fields['monitored_categories']]); ?>
            <tr>
                <th scope="row"><?php esc_html_e('IDs of the categories:', 'media-consumption-log'); ?></th>
                <td><?php echo esc_html($categories_string); ?></td>
            </tr>
        </table>

        <h3><?php esc_html_e('Statistics', 'media-consumption-log'); ?></h3>
        <table class="form-table">
            <?php MclHelpers::template('settings-input-rows', ['rows' => $fields['statistics']]); ?>
        </table>

        <h3><?php esc_html_e('Forgotten', 'media-consumption-log'); ?></h3>
        <table class="form-table">
            <?php MclHelpers::template('settings-input-rows', ['rows' => $fields['forgotten']]); ?>
        </table>

        <h3><?php esc_html_e('Other settings', 'media-consumption-log'); ?></h3>
        <p class="description"><?php echo wp_kses_post(__('<strong>Attention:</strong> These settings should not be changed after using the plugin for some time! They should only be altered after the installation.', 'media-consumption-log')); ?></p>

        <table class="form-table">
            <?php MclHelpers::template('settings-input-rows', ['rows' => $fields['other']]); ?>
        </table>

        <?php submit_button(); ?>
    </form>

    <h3 id="units"><?php esc_html_e('Units', 'media-consumption-log'); ?></h3><hr />
    <p class="description"><?php esc_html_e('Please define the units of the serial categories.', 'media-consumption-log'); ?></p>

    <form method="post" action="options.php">
        <?php settings_fields(MclSettings::SETTINGS_UNITS_GROUP); ?>
        <?php do_settings_sections(MclSettings::SETTINGS_UNITS_GROUP); ?>

        <table class="form-table">
            <?php if (empty($fields['units'])) { ?>
                <tr>
                    <th scope="row"><?php esc_html_e('No monitored serial category!', 'media-consumption-log'); ?></th>
                </tr>
            <?php } ?>
            <?php MclHelpers::template('settings-input-rows', ['rows' => $fields['units']]); ?>
        </table>

        <?php
        if ($has_serials) {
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
            <td><?php
                if (empty($posts_without_mcl_number)) {
                    esc_html_e('Nothing found!', 'media-consumption-log');
                }

                foreach ($posts_without_mcl_number as $i => $post) {
                    echo $i > 0 ? "<br />" : "";
                    edit_post_link(esc_html($post->post_title), "", "", $post->ID);
                }
                ?></td>
        </tr>
    </table>

    <h3 id="title-errors"><?php esc_html_e('Errors in titles', 'media-consumption-log'); ?></h3><hr />
    <p class="description"><?php echo esc_html(sprintf(__('Posts of the serial categories whose title does not follow the scheme "Tag%sChapter 12". Titles without number at the end (e.g. "Complete") are not reported.', 'media-consumption-log'), MclSettings::get_other_separator())); ?></p>

    <table class="form-table">
        <?php if (empty($posts_with_title_errors)) { ?>
            <tr>
                <th scope="row"><?php esc_html_e('Posts', 'media-consumption-log'); ?></th>
                <td><?php esc_html_e('Nothing found!', 'media-consumption-log'); ?></td>
            </tr>
        <?php } ?>
        <?php foreach ($posts_with_title_errors as $error => $group) { ?>
            <?php $repairable = count(array_filter($group['posts'], fn($post) => $post->new_title !== null)); ?>
            <tr>
                <th scope="row"><?php echo esc_html($group['label']); ?> (<?php echo count($group['posts']); ?>)</th>
                <td>
                    <details>
                        <summary><?php esc_html_e('Show posts', 'media-consumption-log'); ?></summary>
                        <?php foreach ($group['posts'] as $post) { ?>
                            <?php edit_post_link(esc_html($post->post_title === trim($post->post_title) ? $post->post_title : '"' . $post->post_title . '"'), "", "", $post->ID); ?>
                            <?php echo empty($post->tag_names) ? "" : "(" . esc_html(implode(", ", $post->tag_names)) . ")"; ?>
                                <?php echo $post->new_title === null ? "" : "&rarr; " . esc_html($post->new_title); ?><br />
                            <?php } ?>
                    </details>
                    <?php if ($repairable > 0) { ?>
                        <br /><input class="button mcl_css_repair_titles" error="<?php echo esc_attr($error); ?>" value="<?php echo esc_attr(sprintf(__('Repair all (%s)', 'media-consumption-log'), $repairable)); ?>" type="submit">
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>

    <h3 id="rename-serial"><?php esc_html_e('Rename serial', 'media-consumption-log'); ?></h3><hr />
    <p class="description"><?php echo wp_kses_post(__('<strong>Attention:</strong> This will rename the tag and all posts which have the serial name in the title!', 'media-consumption-log')); ?></p>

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
