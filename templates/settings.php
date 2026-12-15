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
 * @var array[]   $post_check         ['repairable' => groups, 'manual' => groups, 'check' => groups] (MclSettings::get_post_check)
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
            <td><a href="#general-settings"><?php esc_html_e('General settings', 'media-consumption-log'); ?></a> | <a href="#units"><?php esc_html_e('Units', 'media-consumption-log'); ?></a> | <a href="#rebuild-data"><?php esc_html_e('Rebuild data', 'media-consumption-log'); ?></a> | <a href="#post-check"><?php esc_html_e('Post check', 'media-consumption-log'); ?></a></td>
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

        <h3><?php esc_html_e('Forgotten serials', 'media-consumption-log'); ?></h3>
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

    <h3 id="post-check"><?php esc_html_e('Post check', 'media-consumption-log'); ?></h3><hr />
    <p class="description"><?php echo esc_html(sprintf(__('Checks the posts of the monitored categories: every post needs an mcl_number, and the titles in the serial categories must follow the scheme "Tag%sChapter 12". Titles without number at the end (e.g. "Complete") are not reported.', 'media-consumption-log'), MclSettings::get_other_separator())); ?></p>
    <p class="description"><?php esc_html_e('To rename a serial, rename its tag (Posts > Tags) and repair the titles here.', 'media-consumption-log'); ?></p>

    <h4><?php esc_html_e('Automatically repairable', 'media-consumption-log'); ?></h4>
    <?php foreach ($post_check['repairable'] as $group_key => $group) { ?>
        <?php MclHelpers::template('settings-post-check-group', ['group_key' => $group_key, 'group' => $group, 'part' => 'repairable']); ?>
    <?php } ?>

    <h4><?php esc_html_e('Repair manually', 'media-consumption-log'); ?></h4>
    <p class="description"><?php esc_html_e('Open the post with its link and correct the title or the tag.', 'media-consumption-log'); ?></p>
    <?php foreach ($post_check['manual'] as $group_key => $group) { ?>
        <?php MclHelpers::template('settings-post-check-group', ['group_key' => $group_key, 'group' => $group, 'part' => 'manual']); ?>
    <?php } ?>

    <h4><?php esc_html_e('To check', 'media-consumption-log'); ?></h4>
    <p class="description"><?php esc_html_e('These posts can be correct (for example extra chapters within "to"), but are worth a look. A mcl_number of 0 is not listed, it hides a post from the statistics.', 'media-consumption-log'); ?></p>
    <?php foreach ($post_check['check'] as $group_key => $group) { ?>
        <?php MclHelpers::template('settings-post-check-group', ['group_key' => $group_key, 'group' => $group, 'part' => 'check']); ?>
    <?php } ?>

    <div id="mcl_loading"></div>
</div>
