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

class MclNumber
{

    // Custom field with the consumed count of a post
    const META_KEY = 'mcl_number';

    public static function add_default_custom_field($post_id)
    {
        add_post_meta($post_id, self::META_KEY, '', true);
    }

    // Set mcl_number from the title, when it isn't set
    public static function check_mcl_number_after_saving($post_id)
    {
        if (get_post_status($post_id) != 'publish') {
            return;
        }

        $mcl_number = get_post_meta($post_id, self::META_KEY, true);

        if (is_numeric($mcl_number) && $mcl_number >= 0) {
            return;
        }

        $mcl_number = MclTitle::mcl_number(get_post($post_id)->post_title, MclSettings::is_half_steps_post($post_id));

        update_post_meta($post_id, self::META_KEY, $mcl_number);
    }
}
