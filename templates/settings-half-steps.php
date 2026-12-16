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
 * Tab "Half steps" of the settings page, saved in the option MclSettings::SETTING_HALF_STEPS
 *
 * @var object[] $serials    Set serials (MclSettings::get_half_step_serials)
 * @var object[] $categories Serial categories for the select
 * @var object[] $tags       Tags of the serial categories for the select, cats are their categories
 */
$name = MclSettings::SETTING_HALF_STEPS;
$set = $serials;
$head = function () {
    ?>
    <th><?php esc_html_e('Serial', 'media-consumption-log'); ?></th>
    <th><?php esc_html_e('Category', 'media-consumption-log'); ?></th>
    <th><?php esc_html_e('Posts with half steps', 'media-consumption-log'); ?></th>
    <th><?php esc_html_e('Posts', 'media-consumption-log'); ?></th>
    <?php
};
$cells = function ($serial) {
    ?>
    <td><?php echo esc_html($serial->tag_name); ?></td>
    <td><?php echo esc_html($serial->cat_name); ?></td>
    <td><?php echo esc_html(number_format_i18n($serial->half_posts)); ?></td>
    <td><?php echo esc_html(number_format_i18n($serial->posts)); ?></td>
    <?php
};
?>
<p class="description"><?php esc_html_e('Serials which have half steps (for example "Chapter 12.5") between the normal chapters. For these serials "to" counts every half step ("12 to 13" = 3: 12, 12.5 and 13) and Quick Post offers the next half step. The other serials only get whole numbers in Quick Post.', 'media-consumption-log'); ?></p>
<p class="description"><?php echo esc_html(sprintf(__('Single bonus chapters of other serials can be added as list, the highest number is the last consumed: "%s" = 33.', 'media-consumption-log'), '1' . MclSettings::get_other_to() . '30, 8.5, 16.5' . MclSettings::get_other_and() . '24.5')); ?></p>

<form method="post" action="options.php">
    <?php settings_fields(MclSettings::SETTINGS_HALF_STEPS_GROUP); ?>

    <?php foreach ($set as $serial) { ?>
        <input type="hidden" name="<?php echo esc_attr($name); ?>[]" value="<?php echo esc_attr($serial->key); ?>">
    <?php } ?>

    <h3><?php esc_html_e('Add serial', 'media-consumption-log'); ?></h3>
    <?php if (empty($categories)) { ?>
        <p><strong><?php esc_html_e('No monitored serial category!', 'media-consumption-log'); ?></strong></p>
    <?php } else { ?>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="mcl_half_steps_cat"><?php esc_html_e('Category', 'media-consumption-log'); ?></label></th>
                <td>
                    <select id="mcl_half_steps_cat" name="<?php echo esc_attr($name); ?>[add_cat]">
                        <option value=""></option>
                        <?php foreach ($categories as $category) { ?>
                            <option value="<?php echo esc_attr($category->term_id); ?>"><?php echo esc_html($category->name); ?></option>
                        <?php } ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="mcl_half_steps_tag"><?php esc_html_e('Serial', 'media-consumption-log'); ?></label></th>
                <td>
                    <select id="mcl_half_steps_tag" name="<?php echo esc_attr($name); ?>[add_tag]">
                        <option value=""></option>
                        <?php foreach ($tags as $tag) { ?>
                            <option value="<?php echo esc_attr($tag->tag_term_id); ?>" data-cats="<?php echo esc_attr(implode(',', $tag->cats)); ?>"><?php echo esc_html($tag->tag_name); ?></option>
                        <?php } ?>
                    </select>
                    <input type="submit" class="button" value="<?php esc_attr_e('Add', 'media-consumption-log'); ?>">
                    <p class="description"><?php esc_html_e('The serial needs one post in the category, so it has a tag. After that you can add it here before the first half step.', 'media-consumption-log'); ?></p>
                </td>
            </tr>
        </table>
    <?php } ?>

    <h3><?php esc_html_e('Serials with half steps', 'media-consumption-log'); ?></h3>
    <?php if (empty($set)) { ?>
        <p><?php esc_html_e('No serial yet.', 'media-consumption-log'); ?></p>
    <?php } else { ?>
        <table class="widefat striped">
            <thead>
                <tr><?php $head(); ?><td></td></tr>
            </thead>
            <tbody>
                <?php foreach ($set as $serial) { ?>
                    <tr>
                        <?php $cells($serial); ?>
                        <td class="mcl_css_half_steps_remove"><button type="submit" class="button button-small" name="<?php echo esc_attr($name); ?>[remove]" value="<?php echo esc_attr($serial->key); ?>"><?php esc_html_e('Remove', 'media-consumption-log'); ?></button></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } ?>
</form>

