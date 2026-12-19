<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

/**
 * Post check of the settings: published posts of the monitored categories with problems, in groups which can be
 * repaired automatically, which must be repaired by hand and which are worth a look. The title is only checked in
 * serial categories (MclTitle::errors), the mcl_number in all monitored categories.
 */
class MclPostCheck
{

    /**
     * @return array[] ['repairable' => groups, 'manual' => groups, 'check' => groups], also the groups without posts.
     *                 group: ['label' => string, 'posts' => [post, ...]]
     *                 post: ID, post_title, post_date, tag_names, cat_names, mcl_number (stored),
     *                 new_value (repaired title or mcl_number in repairable groups, mcl_number from the title in check)
     */
    public static function run(): array
    {
        $groups = array_map(fn($part) => array_map(fn($label) => ['label' => $label, 'posts' => []], $part), self::labels());
        $add = function (string $part, string $group, object $post, $new_value = null) use (&$groups) {
            $groups[$part][$group]['posts'][] = (object) [
                'ID' => $post->ID,
                'post_title' => $post->post_title,
                'post_date' => $post->post_date,
                'tag_names' => $post->tag_names,
                'cat_names' => $post->cat_names,
                'mcl_number' => $post->mcl_number,
                'new_value' => $new_value,
            ];
        };

        $posts = self::posts();
        $multi_part_words = self::multi_part_words($posts);

        foreach ($posts as $post) {
            if ($post->serial) {
                foreach (MclTitle::errors($post->post_title, $post->tag_names) as $error) {
                    $new_title = MclTitle::repair($post->post_title, $post->tag_names, $error);

                    if ($new_title !== null) {
                        $add('repairable', $error, $post, $new_title);
                    } elseif (!in_array($error, ['name', 'case'], true)) {
                        // Name or case with several tags can't be repaired, the post is listed in "several_tags"
                        $add('manual', $error, $post);
                    }
                }
            }

            if (count($post->tag_names) >= 2) {
                $add('manual', 'several_tags', $post);
            }

            if (count($post->cat_names) >= 2) {
                $add('manual', 'several_cats', $post);
            }

            $unclear = in_array(MclTitle::unit_word($post->post_title), $multi_part_words, true);

            if ($post->mcl_missing) {
                // A post of a non serial or recurring category is one part, a serial only when it's clear from the title
                $mcl_number = $post->serial ? MclTitle::clear_mcl_number($post->post_title, $post->half_steps) : 1;

                if ($mcl_number !== null && !$unclear) {
                    $add('repairable', 'mcl_number', $post, $mcl_number);
                } else {
                    $add('manual', 'mcl_number', $post);
                }

                continue;
            }

            // Conspicuous mcl_numbers, maybe correct. 0 is left out, it hides a post from the statistics.
            $mcl_number = (int) $post->mcl_number;

            if ($mcl_number == 0) {
                continue;
            }

            if (!$post->serial) {
                if ($mcl_number != 1) {
                    $add('check', 'mcl_one_part', $post, 1);
                }

                continue;
            }

            $from_title = MclTitle::clear_mcl_number($post->post_title, $post->half_steps);

            if ($from_title !== null && $from_title != $mcl_number && !$unclear) {
                $add('check', $mcl_number < $from_title ? 'mcl_too_small' : 'mcl_too_large', $post, $from_title);
            }
        }

        return $groups;
    }

    private static function labels(): array
    {
        return [
            'repairable' => [
                'spaces' => __('Spaces at the start, at the end or double', 'media-consumption-log'),
                'name' => __('Name differs from the tag', 'media-consumption-log'),
                'case' => __('Upper and lower case differ from the tag', 'media-consumption-log'),
                'mcl_number' => __('Posts without or with an invalid mcl_number', 'media-consumption-log'),
            ],
            'manual' => [
                'separator' => sprintf(__('Separator "%s" is missing', 'media-consumption-log'), trim(MclSettings::keyword('other_separator'))),
                'no_tag' => __('No tag', 'media-consumption-log'),
                'several_tags' => __('Posts with two or more tags', 'media-consumption-log'),
                'several_cats' => __('Posts with two or more monitored categories', 'media-consumption-log'),
                'mcl_number' => __('Posts without or with an invalid mcl_number, not clear from the title', 'media-consumption-log'),
            ],
            'check' => [
                'mcl_too_small' => __('mcl_number lower than calculated from the title', 'media-consumption-log'),
                'mcl_too_large' => __('mcl_number higher than calculated from the title', 'media-consumption-log'),
                'mcl_one_part' => __('Non serial or recurring post with mcl_number other than 1', 'media-consumption-log'),
            ],
        ];
    }

    /**
     * Published posts of the monitored categories with tags, categories and mcl_number
     *
     * @return object[] ID, post_title, post_date, tag_names, cat_names, serial, half_steps, mcl_missing (no valid
     *                  mcl_number), mcl_number (stored value, null without)
     */
    private static function posts(): array
    {
        global $wpdb;

        $ids = array_keys(MclSettings::category_types());

        if (empty($ids)) {
            return [];
        }

        // One row per post, category and tag
        $rows = $wpdb->get_results("
            SELECT DISTINCT p.ID, p.post_title, p.post_date, cat_tt.term_id AS cat_id, tag.term_id AS tag_id, tag.name AS tag_name, pm.meta_value AS mcl_number
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->term_relationships} cat_tr ON cat_tr.object_id = p.ID
            INNER JOIN {$wpdb->term_taxonomy} cat_tt ON cat_tt.term_taxonomy_id = cat_tr.term_taxonomy_id
                                                    AND cat_tt.taxonomy = 'category'
                                                    AND cat_tt.term_id IN (" . implode(',', $ids) . ")
            LEFT JOIN ({$wpdb->term_relationships} tag_tr
                       INNER JOIN {$wpdb->term_taxonomy} tag_tt ON tag_tt.term_taxonomy_id = tag_tr.term_taxonomy_id
                                                               AND tag_tt.taxonomy = 'post_tag'
                       INNER JOIN {$wpdb->terms} tag ON tag.term_id = tag_tt.term_id)
                   ON tag_tr.object_id = p.ID
            LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '" . MclData::META_KEY . "'
            WHERE p.post_type = 'post'
              AND p.post_status = 'publish'
            ORDER BY p.ID
        ");

        $posts = [];
        $cat_names = [];

        foreach ($rows as $row) {
            $post = $posts[$row->ID] = $posts[$row->ID] ?? (object) [
                'ID' => (int) $row->ID,
                'post_title' => $row->post_title,
                'post_date' => $row->post_date,
                'tag_names' => [],
                'cat_names' => [],
                'serial' => false,
                'half_steps' => false,
                'mcl_missing' => true,
                'mcl_number' => null,
            ];
            $cat_name = $cat_names[$row->cat_id] = $cat_names[$row->cat_id] ?? get_cat_name($row->cat_id);

            if ($row->tag_name !== null && !in_array($tag_name = MclData::tag_name($row->tag_name), $post->tag_names, true)) {
                $post->tag_names[] = $tag_name;
            }

            if (!in_array($cat_name, $post->cat_names, true)) {
                $post->cat_names[] = $cat_name;
            }

            $post->serial = $post->serial || MclSettings::type($row->cat_id) == 'serial';
            $post->half_steps = $post->half_steps || ($row->tag_id !== null && MclSettings::is_half_steps($row->tag_id, $row->cat_id));
            // An invalid mcl_number ("1.5", "-1", text) is handled like a missing one
            $post->mcl_missing = $post->mcl_missing && !ctype_digit(trim((string) $row->mcl_number));
            $post->mcl_number = trim((string) $row->mcl_number) === '' ? $post->mcl_number : $row->mcl_number;
        }

        return $posts;
    }

    /**
     * Words like "Season" which mostly have more than one part in the serial posts with mcl_number
     * ("Name - Season 2" with mcl_number 12), so "one part = 1" is not clear for them
     *
     * @return string[]
     */
    private static function multi_part_words(array $posts): array
    {
        $counts = [];

        foreach ($posts as $post) {
            $word = $post->serial && !$post->mcl_missing ? MclTitle::unit_word($post->post_title) : null;

            if ($word !== null) {
                $counts[$word][(int) $post->mcl_number > 1 ? 'more' : 'one'] = ($counts[$word][(int) $post->mcl_number > 1 ? 'more' : 'one'] ?? 0) + 1;
            }
        }

        return array_keys(array_filter($counts, fn($count) => ($count['more'] ?? 0) > ($count['one'] ?? 0)));
    }
}
