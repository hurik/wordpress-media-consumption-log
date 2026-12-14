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

// Everything about post titles of serials: "Name - Chapter 12", "Name - S01E05", "Name - 5 and 6", "Name - 5 to 8"
// The separator (" - "), "and" and "to" are set in the settings.
class MclTitle
{

    /**
     * "Name - Chapter 12" => ["Name - ", "Chapter", "12"], "Name - 12" => ["Name - ", "12"]
     *
     * @param string $title
     * @return string[] [name with separator, word, number] or [name with separator, number]
     */
    public static function parse($title)
    {
        $title = trim($title);
        $title_exploded = explode(MclSettings::get_other_separator(), $title);
        $status = end($title_exploded);
        $status_exploded = explode(" ", $status);
        $first_part = str_replace($status, "", $title);

        if (count($status_exploded) < 2) {
            return [$first_part, $status];
        }

        return [$first_part, $status_exploded[0], end($status_exploded)];
    }

    /**
     * "Name - Chapter 12" => "Chapter 12", "Name - 12" => "12"
     *
     * @param string $title
     * @return string
     */
    public static function last_consumed($title)
    {
        $parts = self::parse($title);

        return count($parts) == 2 ? $parts[1] : $parts[1] . " " . $parts[2];
    }

    /**
     * "Name - Chapter 12" => "12", titles without word before the number stay complete
     *
     * @param string $title
     * @return string
     */
    public static function number_only($title)
    {
        $separator = MclSettings::get_other_separator();
        $separator_position = strrpos($title, $separator);
        $name = $separator_position !== false ? substr($title, 0, $separator_position) : $title;

        return str_replace($name . $separator . self::parse($title)[1] . ' ', '', $title);
    }

    /**
     * "Name - 12" => "Name", used as tag for new posts
     *
     * @param string $title
     * @return string
     */
    public static function without_number($title)
    {
        $separator = MclSettings::get_other_separator();
        $title_exploded = explode($separator, $title);

        return str_replace($separator . end($title_exploded), "", $title);
    }

    /**
     * "Old - 12" => "New - 12"
     *
     * @param string $title
     * @param string $old_name
     * @param string $new_name
     * @return string
     */
    public static function rename($title, $old_name, $new_name)
    {
        $separator = MclSettings::get_other_separator();

        return str_replace($old_name . $separator, $new_name . $separator, $title);
    }

    /**
     * Compares the last number of the titles ("Name - S01E05" => 0105), titles without number count as newer
     *
     * @param string $new_title
     * @param string $old_title
     * @return bool
     */
    public static function is_newer($new_title, $old_title)
    {
        $numbers = [];

        foreach ([$new_title, $old_title] as $title) {
            $title_exploded = explode(" ", trim($title));
            $number = end($title_exploded);
            $numbers[] = !is_numeric($number) && preg_match('/[SEVCP]/', $number) ? preg_replace('/[SEVCP]/', '', $number) : $number;
        }

        return !is_numeric($numbers[0]) || !is_numeric($numbers[1]) || $numbers[0] >= $numbers[1];
    }

    /**
     * Consumed count: "Name - 5" = 1, "Name - 5 and 6" = 2, "Name - 5 to 8" = 4, "S01E05 to S01E08" = 4
     *
     * @param string $title
     * @return int|float Whole number, float only from ceil()
     */
    public static function mcl_number($title)
    {
        $title_exploded = explode(MclSettings::get_other_separator(), $title);
        $number = end($title_exploded);

        if (count($title_exploded) < 2) {
            return 1;
        }

        if (str_contains($number, MclSettings::get_other_and())) {
            return 2;
        }

        if (str_contains($number, MclSettings::get_other_to()) && preg_match_all('!\d+(?:\.\d+)?!', $number, $matches)) {
            // Last number - last number of the first half + 1
            $numbers = $matches[0];

            return max(0, ceil(floatval(end($numbers)) - floatval($numbers[(int) (count($numbers) / 2 - 1)]) + 1));
        }

        return 1;
    }

    /**
     * Without spaces at the start and the end and without double spaces: " Name  - 12 " => "Name - 12"
     *
     * @param string $title
     * @return string
     */
    public static function clean($title)
    {
        return preg_replace('/ {2,}/', ' ', trim($title));
    }

    /**
     * Errors in the naming scheme of a serial post "Tag name - Chapter 12". The other checks use the title without
     * the extra spaces, so a double space is only reported once.
     *
     * @param string   $title
     * @param string[] $tag_names Names of the tags of the post, as shown (with ", " instead of "--")
     * @return string[] Keys of the errors: spaces, separator, no_tag, name, case
     */
    public static function errors($title, $tag_names)
    {
        $errors = [];
        $clean = self::clean($title);
        $separator = MclSettings::get_other_separator();
        $separator_position = strrpos($clean, $separator);

        if ($clean !== $title) {
            $errors[] = 'spaces';
        }

        if ($separator_position === false) {
            $errors[] = 'separator';
        } else if (empty($tag_names)) {
            $errors[] = 'no_tag';
        } else {
            $name = substr($clean, 0, $separator_position);

            if (!in_array($name, $tag_names, true)) {
                $same_ignoring_case = array_filter($tag_names, fn($tag_name) => strcasecmp($name, $tag_name) == 0);
                $errors[] = empty($same_ignoring_case) ? 'name' : 'case';
            }
        }

        return $errors;
    }

    /**
     * Title without an error of MclTitle::errors(). The tag is the name of the serial, so the title gets the name of the
     * tag (only with exactly one tag). Repairing the name also removes the extra spaces.
     *
     * @param string   $title
     * @param string[] $tag_names
     * @param string   $error spaces, name or case
     * @return string|null Repaired title, null when it can't be repaired automatically
     */
    public static function repair($title, $tag_names, $error)
    {
        $clean = self::clean($title);

        if ($error == 'spaces') {
            return $clean;
        }

        $separator = MclSettings::get_other_separator();
        $separator_position = strrpos($clean, $separator);

        if (!in_array($error, ['name', 'case'], true) || count($tag_names) != 1 || $separator_position === false) {
            return null;
        }

        return $tag_names[0] . substr($clean, $separator_position);
    }
}
