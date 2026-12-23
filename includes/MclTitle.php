<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

/**
 * Titles of serial posts: "Name - Chapter 12", "Name - S01E05", "Name - 5 and 6", "Name - 5 to 8".
 * The separator (" - "), "and" and "to" come from the settings.
 */
class MclTitle
{

    private static function separator(): string
    {
        return MclSettings::keyword('other_separator');
    }

    private static function keyword_and(): string
    {
        return MclSettings::keyword('other_and');
    }

    private static function keyword_to(): string
    {
        return MclSettings::keyword('other_to');
    }

    /**
     * "Name - Chapter 12" => ["Name - ", "Chapter", "12"], "Name - 12" => ["Name - ", "12"]. The number is the highest
     * number: "Name - Chapter 1 to 7, 6.5" => ["Name - ", "Chapter", "7"], "Name - 5 and 6" => ["Name - ", "6"]
     *
     * @return string[] [name with separator, word, number] or [name with separator, number]
     */
    public static function parse(string $title): array
    {
        $title = trim($title);
        $parts = explode(self::separator(), $title);
        $status = end($parts);
        $words = explode(' ', $status);
        $name = str_replace($status, '', $title);

        if (count($words) < 2) {
            return [$name, $status];
        }

        // Without separator the first and the last word
        if (count($parts) < 2) {
            return [$name, $words[0], end($words)];
        }

        $number = self::highest_number($words);

        // Without word before the number ("5 and 6")
        return preg_match('!\d!', $words[0]) ? [$name, $number] : [$name, $words[0], $number];
    }

    // Word with the highest number ("1", "to", "7,", "6.5" => "7"), the last word when there is no number
    private static function highest_number(array $words): string
    {
        $highest = null;
        $highest_numbers = null;

        foreach ($words as $word) {
            $word = rtrim($word, ',');
            $numbers = self::numbers($word);

            if ($numbers !== null && ($highest === null || self::compare_numbers($numbers, $highest_numbers) >= 0)) {
                $highest = $word;
                $highest_numbers = $numbers;
            }
        }

        return $highest ?? rtrim(end($words), ',');
    }

    // "12" => [12], "12.5" => [12.5], "S01E05" => [1, 5], "B6C41P07" => [6, 41, 7], null without number
    private static function numbers(string $word): ?array
    {
        return preg_match_all('!\d+(?:\.\d+)?!', $word, $matches) ? array_map('floatval', $matches[0]) : null;
    }

    // Number by number: [6, 42] is higher than [6, 41, 7], [1, 5] is lower than [1, 5, 1]
    private static function compare_numbers(array $a, array $b): int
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

    // "Name - Chapter 12" => "Chapter 12", "Name - 12" => "12"
    public static function last_consumed(string $title): string
    {
        $parts = self::parse($title);

        return count($parts) == 2 ? $parts[1] : $parts[1] . ' ' . $parts[2];
    }

    // "Name - Chapter 12" => "12", titles without word before the number stay complete
    public static function number_only(string $title): string
    {
        $separator = self::separator();
        $position = strrpos($title, $separator);
        $name = $position !== false ? substr($title, 0, $position) : $title;

        return str_replace($name . $separator . self::parse($title)[1] . ' ', '', $title);
    }

    // "Name - 12" => "Name", the tag of a new serial
    public static function without_number(string $title): string
    {
        $parts = explode(self::separator(), $title);

        return str_replace(self::separator() . end($parts), '', $title);
    }

    // Highest number of the title to find the latest post of a serial: "Name - Episode S01E05" => "S01E05"
    public static function order_key(string $title): string
    {
        $parts = self::parse($title);

        return end($parts);
    }

    // Compares two order keys, a title without number counts as newer
    public static function is_newer(string $new_key, string $old_key): bool
    {
        // Number by number, so "S02E01" is newer than "S01E100"
        $seasons = '/^(?:[SEVCP]+\d+){2,}(?:\.\d+)?$/';

        if (preg_match($seasons, $new_key) && preg_match($seasons, $old_key)) {
            return self::compare_numbers(self::numbers($new_key), self::numbers($old_key)) >= 0;
        }

        [$new_key, $old_key] = preg_replace('/[SEVCP]/', '', [$new_key, $old_key]);

        return !is_numeric($new_key) || !is_numeric($old_key) || $new_key >= $old_key;
    }

    /**
     * Consumed count when a post is saved: like clear_mcl_number ("Name - 1 to 30, 8.5, 16.5 and 24.5" = 33), else
     * "Name - 5 and 6" = 2, "Name - 5 to 8.5" = 5 (decimals rounded up), titles without number = 1
     *
     * @return int|float|null Whole number, float only from ceil(). null when a range can't be counted
     *                        ("S01E20 to S02E02"), then it has to be set by hand
     */
    public static function mcl_number(string $title, bool $half_steps = false)
    {
        $clear = self::clear_mcl_number($title, $half_steps);

        if ($clear !== null) {
            return $clear;
        }

        $parts = explode(self::separator(), $title);
        $number = end($parts);

        if (count($parts) < 2) {
            return 1;
        }

        if (self::has_uncountable_range($number)) {
            return null;
        }

        if (str_contains($number, self::keyword_and())) {
            return 2;
        }

        if (str_contains($number, self::keyword_to()) && preg_match_all('!\d+(?:\.\d+)?!', $number, $matches)) {
            // Last number - last number of the first half + 1
            $numbers = $matches[0];

            return max(0, ceil(floatval(end($numbers)) - floatval($numbers[(int) (count($numbers) / 2 - 1)]) + 1));
        }

        return 1;
    }

    // Range "to" over the end of a season, volume, ... ("S01E20 to S02E02", "S01E20 to 22") or backwards ("8 to 5")
    private static function has_uncountable_range(string $part): bool
    {
        foreach (preg_split('/, |' . preg_quote(self::keyword_and(), '/') . '/', $part) as $item) {
            $sides = explode(self::keyword_to(), $item);

            if (count($sides) != 2) {
                continue;
            }

            $from = self::numbers($sides[0]);
            $to = self::numbers($sides[1]);

            if ($from !== null && $to !== null && (array_slice($from, 0, -1) != array_slice($to, 0, -1) || end($to) < end($from))) {
                return true;
            }
        }

        return false;
    }

    // Without spaces at the start and the end and without double spaces: " Name  - 12 " => "Name - 12"
    public static function clean(string $title): string
    {
        return preg_replace('/ {2,}/', ' ', trim($title));
    }

    /**
     * Errors in the naming scheme "Tag name - Chapter 12". The other checks use the title without the extra spaces, so
     * a double space is only reported once.
     *
     * @param string[] $tag_names Names of the tags of the post, as shown (", " instead of "--")
     * @return string[] spaces, separator, no_tag, name, case
     */
    public static function errors(string $title, array $tag_names): array
    {
        $errors = [];
        $clean = self::clean($title);
        $position = strrpos($clean, self::separator());

        if ($clean !== $title) {
            $errors[] = 'spaces';
        }

        if ($position === false) {
            $errors[] = 'separator';
        } elseif (empty($tag_names)) {
            $errors[] = 'no_tag';
        } else {
            // The block editor saves "&" as "&amp;"
            $name = wp_specialchars_decode(substr($clean, 0, $position), ENT_QUOTES);

            if (!in_array($name, $tag_names, true)) {
                $same_ignoring_case = array_filter($tag_names, fn($tag_name) => strcasecmp($name, $tag_name) == 0);
                $errors[] = empty($same_ignoring_case) ? 'name' : 'case';
            }
        }

        return $errors;
    }

    /**
     * Title without the error. The tag is the name of the serial, so the title gets the name of the tag (only with
     * exactly one tag). Repairing the name also removes the extra spaces.
     *
     * @param string $error spaces, name or case
     * @return string|null null when it can't be repaired automatically
     */
    public static function repair(string $title, array $tag_names, string $error): ?string
    {
        $clean = self::clean($title);

        if ($error == 'spaces') {
            return $clean;
        }

        $position = strrpos($clean, self::separator());

        if (!in_array($error, ['name', 'case'], true) || count($tag_names) != 1 || $position === false) {
            return null;
        }

        return $tag_names[0] . substr($clean, $position);
    }

    /**
     * mcl_number only when it is clear from the title, for the automatic repair of the post check.
     * Lists ("12, 12.5 and 13", "7, Omake and 8", "1 to 30, 8.5 and 16.5") count every part, a range "to" only counts
     * when all numbers except the last are the same ("S01E01 to S01E08" = 8, but not "S01E20 to S02E02") and has no
     * decimal numbers. With half steps every half step counts ("535 to 536" = 3, "536.5 to 538.5" = 5).
     * A title with one part counts 1 when it ends with a number ("Chapter 12"), "Complete" or "Oneshot" are not clear.
     *
     * @return int|null null when it is not clear and has to be set by hand
     */
    public static function clear_mcl_number(string $title, bool $half_steps = false): ?int
    {
        $part = self::last_part($title);

        if ($part === null) {
            return null;
        }

        $items = preg_split('/, |' . preg_quote(self::keyword_and(), '/') . '/', $part);

        if (count($items) == 1 && !str_contains($part, self::keyword_to())) {
            return preg_match('!\d$!', $part) ? 1 : null;
        }

        $count = 0;

        foreach ($items as $item) {
            $item_count = str_contains($item, self::keyword_to()) ? self::range_count($item, $half_steps) : 1;

            if ($item_count === null) {
                return null;
            }

            $count += $item_count;
        }

        return $count;
    }

    // Word before the number of a title with one part: "Name - Season 2" => "Season", else null
    public static function unit_word(string $title): ?string
    {
        $part = self::last_part($title);

        if ($part === null || preg_match('/, |' . preg_quote(self::keyword_and(), '/') . '|' . preg_quote(self::keyword_to(), '/') . '/', $part)) {
            return null;
        }

        $words = explode(' ', $part);

        return count($words) > 1 ? $words[0] : null;
    }

    // Part after the last separator, null without separator
    private static function last_part(string $title): ?string
    {
        $clean = self::clean($title);
        $position = strrpos($clean, self::separator());

        return $position === false ? null : substr($clean, $position + strlen(self::separator()));
    }

    // "S01E01 to S01E08" = 8, null when the season differs, a side has no number or a number is a decimal.
    // With half steps "535 to 536" = 3, null when a number is no whole or half number
    private static function range_count(string $range, bool $half_steps): ?int
    {
        $sides = explode(self::keyword_to(), $range);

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
