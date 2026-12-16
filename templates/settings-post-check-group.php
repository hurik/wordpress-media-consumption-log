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
 * One group of the section "Post check" in the settings: table of the posts, repair button when repairable (both
 * only shown when the group is opened).
 * A group without posts only shows that nothing was found.
 *
 * @var string $group_key  Key of the group, sent to MclSettings::repair_posts
 * @var array  $group      ['label' => string, 'posts' => [post, ...]] (MclSettings::get_post_check)
 * @var string $part       repairable, manual or check
 */
$repairable = $part == 'repairable';
$is_mcl_number = $group_key == 'mcl_number';
?>
<?php if (empty($group['posts'])) { ?>
    <div class="mcl_css_post_check_group mcl_css_post_check_empty">
        <span class="dashicons dashicons-yes"></span> <?php echo esc_html($group['label']); ?> (0)
    </div>
    <?php return; ?>
<?php } ?>
<div class="mcl_css_post_check_group">
    <details>
        <summary><strong><?php echo esc_html($group['label']); ?></strong> (<?php echo count($group['posts']); ?>)</summary>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Post', 'media-consumption-log'); ?></th>
                    <th><?php esc_html_e('Date', 'media-consumption-log'); ?></th>
                    <th><?php esc_html_e('Tag', 'media-consumption-log'); ?></th>
                    <th><?php esc_html_e('Category', 'media-consumption-log'); ?></th>
                    <?php if ($is_mcl_number) { ?>
                        <th><?php esc_html_e('mcl_number', 'media-consumption-log'); ?></th>
                    <?php } ?>
                    <?php if ($repairable) { ?>
                        <th><?php echo $is_mcl_number ? esc_html__('New mcl_number', 'media-consumption-log') : esc_html__('After repair', 'media-consumption-log'); ?></th>
                    <?php } else if ($part == 'check') { ?>
                        <th><?php esc_html_e('mcl_number', 'media-consumption-log'); ?></th>
                        <th><?php esc_html_e('From the title', 'media-consumption-log'); ?></th>
                        <th></th>
                    <?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($group['posts'] as $post) { ?>
                    <tr>
                        <td><?php edit_post_link(esc_html($post->post_title === trim($post->post_title) ? $post->post_title : '"' . $post->post_title . '"'), "", "", $post->ID); ?></td>
                        <td nowrap><?php echo esc_html(mysql2date(MclSettings::get_statistics_daily_date_format(), $post->post_date)); ?></td>
                        <td><?php echo esc_html(implode(", ", $post->tag_names)); ?></td>
                        <td><?php echo esc_html(implode(", ", $post->cat_names)); ?></td>
                        <?php if ($is_mcl_number) { ?>
                            <td><?php echo $post->mcl_number === null ? '&ndash;' : esc_html('"' . $post->mcl_number . '"'); ?></td>
                        <?php } ?>
                        <?php if ($repairable) { ?>
                            <td><?php echo esc_html($post->new_value); ?></td>
                        <?php } else if ($part == 'check') { ?>
                            <td><?php echo esc_html($post->mcl_number); ?></td>
                            <td><?php echo $post->new_value === null ? '&ndash;' : esc_html($post->new_value); ?></td>
                            <td><?php if ($post->new_value !== null) { ?><input class="button button-small mcl_css_fix_mcl_number" group="<?php echo esc_attr($group_key); ?>" post-id="<?php echo (int) $post->ID; ?>" value="<?php echo esc_attr(sprintf(__('Set to %s', 'media-consumption-log'), $post->new_value)); ?>" type="submit"><?php } ?></td>
                        <?php } ?>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
        <?php if ($repairable) { ?>
            <input class="button mcl_css_repair_posts" group="<?php echo esc_attr($group_key); ?>" value="<?php echo esc_attr(sprintf(__('Repair all (%s)', 'media-consumption-log'), count($group['posts']))); ?>" type="submit">
        <?php } ?>
    </details>
</div>
