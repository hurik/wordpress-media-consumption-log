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
 * Tab "Post check" of the settings page
 *
 * @var array[] $post_check ['repairable' => groups, 'manual' => groups, 'check' => groups] (MclSettings::get_post_check)
 */
?>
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
