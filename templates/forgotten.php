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
 * Admin page Forgotten (MclForgotten::create_page)
 *
 * @var string[] $nav  Links to the categories (HTML)
 * @var string   $html Tables of the categories (HTML)
 */
?>
<div class="wrap">
    <h2>Media Consumption Log - <?php esc_html_e('Forgotten serials', 'media-consumption-log'); ?></h2><br />
    <table class="widefat">
        <colgroup>
            <col width="1%">
            <col width="99%">
        </colgroup>
        <tr>
            <th nowrap valign="top"><strong><?php esc_html_e('Quick Navigation', 'media-consumption-log'); ?></strong></th>
            <td><?php echo implode(" | ", $nav); ?></td>
        </tr>
    </table>
    <?php echo $html; ?>
    <?php echo MclHelpers::back_to_top_button(); ?>
</div>
