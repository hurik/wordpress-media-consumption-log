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
 * Admin page Quick Post (MclQuickPost::create_page)
 *
 * @var string $nav_html    Rows of the navigation (HTML)
 * @var string $recent_html Rows of the recently published posts (HTML)
 * @var string $cats_html   Forms and tables of the categories (HTML)
 */
?>
<div class="wrap">
    <h2>Media Consumption Log - <?php esc_html_e('Quick Post', 'media-consumption-log'); ?></h2><br />

    <table class="widefat">
        <colgroup>
            <col width="1%">
            <col width="99%">
        </colgroup>
        <thead>
            <tr>
                <th><strong><?php esc_html_e('Category', 'media-consumption-log'); ?></strong></th>
                <th><strong><?php esc_html_e('Quick Navigation', 'media-consumption-log'); ?></strong></th>
            </tr>
        </thead>
        <tbody>
            <?php echo $nav_html; ?>
        </tbody>
    </table>

    <br />

    <table class="widefat">
        <thead>
            <tr>
                <th><strong><?php esc_html_e('Recently Published', 'media-consumption-log'); ?></strong></th>
            </tr>
        </thead>
        <tbody>
            <?php echo $recent_html; ?>
        </tbody>
    </table>

    <?php echo $cats_html; ?>

    <div id="mcl_loading"></div><?php echo MclHelpers::back_to_top_button(); ?>
</div>
