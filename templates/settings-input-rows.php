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
 * Text inputs of the settings page
 *
 * @var array[] $rows [option name, label, value, description (HTML) or null]
 */
foreach ($rows as [$option, $label, $value, $description]) {
    ?>
    <tr>
        <th scope="row"><?php echo esc_html($label); ?></th>
        <td><input type="text" name="<?php echo esc_attr($option); ?>" value="<?php echo esc_attr($value); ?>" style="width:100%;" />
            <?php if ($description !== null) { ?><p class="description"><?php echo wp_kses_post($description); ?></p><?php } ?></td>
    </tr>
    <?php
}
