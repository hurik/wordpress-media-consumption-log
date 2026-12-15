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
 * Admin page Settings (MclSettings::create_page): tabs, the content of the active tab is in templates/settings-<tab>.php
 *
 * @var string[] $tabs     Labels of the tabs, keys are the tabs
 * @var string   $tab      Active tab
 * @var string   $page_url URL of the settings page without tab
 * @var array    $tab_vars Variables of the template of the active tab
 */
?>
<div class="wrap">
    <h2>Media Consumption Log - <?php esc_html_e('Settings', 'media-consumption-log'); ?></h2>

    <nav class="nav-tab-wrapper">
        <?php foreach ($tabs as $key => $label) { ?>
            <a href="<?php echo esc_url(add_query_arg('tab', $key, $page_url)); ?>" class="nav-tab<?php echo $key == $tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html($label); ?></a>
        <?php } ?>
    </nav>

    <?php MclHelpers::template("settings-{$tab}", $tab_vars); ?>

    <div id="mcl_loading"></div>
</div>
