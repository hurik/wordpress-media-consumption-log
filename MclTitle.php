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
     * "Name - Chapter 12" => ["Name - ", "Chapter", "12"], "Name - 12" => ["Name - ", "12"]. The number is the highest
     * number of the title: "Name - Chapter 1 to 7, 6.5" => ["Name - ", "Chapter", "7"], "Name - 5 and 6" => ["Name - ", "6"]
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

        // Without separator the last word
        if (count($title_exploded) < 2) {
            return [$first_part, $status_exploded[0], end($status_exploded)];
        }

        $number = self::highest_number($status_exploded);

        // Without word before the number ("5 and 6")
        if (preg_match('!\d!', $status_exploded[0])) {
            return [$first_part, $number];
        }

        return [$first_part, $status_exploded[0], $number];
    }

    // Number part with the highest number ("1", "to", "7,", "6.5" => "7"), the last one when there is no number
    private static function highest_number($parts)
    {
        $highest = null;

        foreach ($parts as $part) {
            $part = rtrim($part, ',');

            if (self::numbers($part) !== null && ($highest === null || self::compare_numbers(self::numbers($part), self::numbers($highest)) >= 0)) {
                $highest = $part;
            }
        }

        return $highest ?? rtrim(end($parts), ',');
    }

    // "12" => [12], "12.5" => [12.5], "S01E05" => [1, 5], "B6C41P07" => [6, 41, 7], null without number
    private static function numbers($part)
    {
        return preg_match_all('!\d+(?:\.\d+)?!', $part, $matches) ? array_map('floatval', $matches[0]) : null;
    }

    // Number by number: [6, 42] is higher than [6, 41, 7], [1, 5] is lower than [1, 5, 1]
    private static function compare_numbers($a, $b)
    {
        foreach ($a as $i => $number) {
            if (!isset($b[$i])) {
                return 1;
            }

            if ($number != $b[$i]) {
                return $number <=> $b[$i];
            }
        }

        return count($a) <=> count($b);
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
     * Compares the highest number of the titles ("Name - S01E05" => 0105), titles without number count as newer
     *
     * @param string $new_title
     * @param string $old_title
     * @return bool
     */
    public static function is_newer($new_title, $old_title)
    {
        $numbers = [];

        foreach ([$new_title, $old_title] as $title) {
            $parts = self::parse($title);
            $number = end($parts);
            $numbers[] = !is_numeric($number) && preg_match('/[SEVCP]/', $number) ? preg_replace('/[SEVCP]/', '', $number) : $number;
        }

        return !is_numeric($numbers[0]) || !is_numeric($numbers[1]) || $numbers[0] >= $numbers[1];
    }

    /**
     * Consumed count when a post is saved: like clear_mcl_number ("Name - 1 to 30, 8.5, 16.5 and 24.5" = 33), else
     * "Name - 5 and 6" = 2, "Name - 5 to 8" = 4 (decimals rounded up), titles without number = 1
     *
     * @param string $title
     * @param bool   $half_steps Tag and category count half steps (MclSettings::is_half_steps)
     * @return int|float Whole number, float only from ceil()
     */
    public static function mcl_number($title, $half_steps = false)
    {
        $clear = self::clear_mcl_number($title, $half_steps);

        if ($clear !== null) {
            return $clear;
        }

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

    /**
     * mcl_number only when it is clear from the title, for the automatic repair of the post check.
     * Lists ("12, 12.5 and 13", "7, Omake and 8", "1 to 30, 8.5 and 16.5") count every part, a range "to" only counts
     * when all numbers except the last are the same ("S01E01 to S01E08" = 8, but not "S01E20 to S02E02") and has no
     * decimal numbers. With half steps every half step counts ("535 to 536" = 3, "536.5 to 538.5" = 5).
     * A title with one part counts 1 when it ends with a number ("Chapter 12"), "Complete" or "Oneshot" are not clear.
     *
     * @param string $title
     * @param bool   $half_steps Tag and category count half steps (MclSettings::is_half_steps)
     * @return int|null null when it is not clear and has to be set by hand
     */
    public static function clear_mcl_number($title, $half_steps = false)
    {
        $part = self::last_part($title);

        if ($part === null) {
            return null;
        }

        $items = preg_split('/, |' . preg_quote(MclSettings::get_other_and(), '/') . '/', $part);

        if (count($items) == 1 && !str_contains($part, MclSettings::get_other_to())) {
            return preg_match('!\d$!', $part) ? 1 : null;
        }

        $count = 0;

        foreach ($items as $item) {
            $item_count = str_contains($item, MclSettings::get_other_to()) ? self::range_count($item, $half_steps) : 1;

            if ($item_count === null) {
                return null;
            }

            $count += $item_count;
        }

        return $count;
    }

    /**
     * Word before the number of a title with one part: "Name - Season 2" => "Season", else null
     *
     * @param string $title
     * @return string|null
     */
    public static function unit_word($title)
    {
        $part = self::last_part($title);

        if ($part === null || preg_match('/, |' . preg_quote(MclSettings::get_other_and(), '/') . '|' . preg_quote(MclSettings::get_other_to(), '/') . '/', $part)) {
            return null;
        }

        $words = explode(' ', $part);

        return count($words) > 1 ? $words[0] : null;
    }

    // Part after the last separator, null without separator
    private static function last_part($title)
    {
        $clean = self::clean($title);
        $separator_position = strrpos($clean, MclSettings::get_other_separator());

        return $separator_position === false ? null : substr($clean, $separator_position + strlen(MclSettings::get_other_separator()));
    }

    // "S01E01 to S01E08" = 8, null when the season differs, a side has no number or a number is a decimal.
    // With half steps "535 to 536" = 3, null when a number is no whole or half number
    private static function range_count($range, $half_steps)
    {
        $sides = explode(MclSettings::get_other_to(), $range);

        if (count($sides) != 2 || !preg_match_all('!\d+(?:\.\d+)?!', $sides[0], $from) || !preg_match_all('!\d+(?:\.\d+)?!', $sides[1], $to)) {
            return null;
        }

        [$from, $to] = [$from[0], $to[0]];

        if (count($from) != count($to)) {
            return null;
        }

        $steps = $half_steps ? 2 : 1;

        // Only whole numbers, with half steps also ".5"
        foreach (array_merge($from, $to) as $number) {
            if (fmod((float) $number * $steps, 1) != 0) {
                return null;
            }
        }

        // Same season, volume, ...: everything except the last number
        if (array_map('intval', array_slice($from, 0, -1)) !== array_map('intval', array_slice($to, 0, -1))) {
            return null;
        }

        $count = (int) round(((float) end($to) - (float) end($from)) * $steps) + 1;

        return $count > 0 ? $count : null;
    }
}
