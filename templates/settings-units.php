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
 * Tab "Units" of the settings page
 *
 * @var array[] $fields      Inputs of the units in $fields['units']
 * @var bool    $has_serials Units can only be saved when there are serial categories
 */
?>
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
