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
 * Tab "General settings" of the settings page
 *
 * @var array[] $fields            Inputs per section: monitored_categories, statistics, forgotten, other
 * @var string  $categories_string "Name (ID), ..." of all categories
 */
?>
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
