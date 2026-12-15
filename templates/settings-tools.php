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
 * Tab "Tools" of the settings page, the result of "Rebuild data" is shown in #mcl_rebuild_result
 */
?>
<h3><?php esc_html_e('Rebuild data', 'media-consumption-log'); ?></h3>
<p class="description"><?php esc_html_e('Builds the saved data of the statistics, status and Quick Post again from the posts. Normally this happens automatically, it is only needed after changes directly in the database.', 'media-consumption-log'); ?></p>
<p><input class="button button-primary mcl_css_rebuild_data" value="<?php esc_attr_e('Now!', 'media-consumption-log'); ?>" type="submit"></p>

<div id="mcl_rebuild_result"></div>
