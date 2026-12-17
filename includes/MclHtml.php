<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

// HTML parts of the shortcodes and the admin pages
class MclHtml
{

    // anchor("manga", "complete") => "mediastatus-manga-complete"
    public static function anchor(string ...$parts): string
    {
        return implode('-', array_merge(['mediastatus'], $parts));
    }

    /**
     * Entries of a list grouped by the first letter of the tag, the lists are sorted by letter already
     *
     * @return array[] ["#" => [entry, ...], "A" => [entry, ...], ...]
     */
    public static function by_letter(array $entries, array $tags): array
    {
        $letters = [];

        foreach ($entries as $entry) {
            $letters[MclData::letter($tags[$entry->tag]->name)][] = $entry;
        }

        return $letters;
    }

    // Links to the letter anchors: "A | B | C"
    public static function letter_nav(array $letters, string $anchor_prefix, string $separator = ' | '): string
    {
        $links = [];

        foreach (array_keys($letters) as $letter) {
            $links[] = '<a href="#' . esc_attr($anchor_prefix . strtolower($letter)) . '">' . esc_html($letter) . '</a>';
        }

        return implode($separator, $links);
    }

    // ["A", "B", "C"] => "A, B and C"
    public static function enumeration(array $items): string
    {
        $items = array_values(array_unique($items));
        $last = array_pop($items);

        return empty($items) ? (string) $last : implode(', ', $items) . ' ' . __('and', 'media-consumption-log') . ' ' . $last;
    }

    // Round button which scrolls to the top (js/mcl_back_to_top.js)
    public static function back_to_top(): string
    {
        $label = esc_attr__('Back to top', 'media-consumption-log');

        return "<button type=\"button\" class=\"mcl_css_back_to_top\" title=\"{$label}\" aria-label=\"{$label}\"></button>";
    }

    public static function enqueue(bool $back_to_top): void
    {
        wp_enqueue_style('mcl', MCL_URL . 'css/mcl.css', [], MCL_VERSION);

        if ($back_to_top) {
            wp_enqueue_script('mcl-back-to-top', MCL_URL . 'js/mcl_back_to_top.js', [], MCL_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
        }
    }

    // In the head when the main query contains the shortcodes, otherwise the shortcodes add them to the footer
    public static function enqueue_for_main_query(): void
    {
        foreach ((array) ($GLOBALS['wp_query']->posts ?? []) as $post) {
            if (has_shortcode($post->post_content, 'mcl')) {
                self::enqueue(true);
            } elseif (has_shortcode($post->post_content, 'mcl-stats')) {
                self::enqueue(false);
            }
        }
    }
}
