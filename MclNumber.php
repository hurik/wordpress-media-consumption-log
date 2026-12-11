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

    public static function add_default_custom_field($post_id)
    {
        add_post_meta($post_id, 'mcl_number', '', true);
    }

    // Set mcl_number from the title, when it isn't set: "Name - 5" = 1, "Name - 5 and 6" = 2, "Name - 5 to 8" = 4
    public static function check_mcl_number_after_saving($post_id)
    {
        if (get_post_status($post_id) != 'publish') {
            return;
        }

        $mcl_number = get_post_meta($post_id, 'mcl_number', true);

        if (is_numeric($mcl_number) && $mcl_number >= 0) {
            return;
        }

        $mcl_number = 1;
        $title_exploded = explode(MclSettings::get_other_separator(), get_post($post_id)->post_title);
        $current_number = end($title_exploded);

        if (count($title_exploded) < 2) {
            // Do nothing
        } else if (str_contains($current_number, MclSettings::get_other_and())) {
            $mcl_number = 2;
        } else if (str_contains($current_number, MclSettings::get_other_to()) && preg_match_all('!\d+(?:\.\d+)?!', $current_number, $matches)) {
            // "S01E05 to S01E08" => 08 - 05 + 1 (last number - last number of the first half + 1)
            $numbers = $matches[0];
            $mcl_number = max(0, ceil(floatval(end($numbers)) - floatval($numbers[(int) (count($numbers) / 2 - 1)]) + 1));
        }

        update_post_meta($post_id, 'mcl_number', $mcl_number);
    }
}
