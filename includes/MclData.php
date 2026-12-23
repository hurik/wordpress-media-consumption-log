<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

/**
 * Lists and statistics of all pages, built from the posts and saved as JSON in the option mcl_data (not autoloaded).
 * Rebuilt once at the end of a request which changed a post, a tag, a monitored category or a status.
 * Everything which depends on the current day (ranges, averages) is calculated when a page is shown.
 *
 * $data
 * ├── version     string   Plugin version which built the data, other versions rebuild it
 * ├── first_day   string|null "Y-m-d" of the first post, null without posts
 * ├── categories  object[] Monitored categories sorted by name, key is the ID
 * │   ├── id, name, slug
 * │   ├── type    serial, recurring or non_serial
 * │   ├── lists   [RUNNING => entry[], COMPLETE => entry[], ABANDONED => entry[]], sorted by letter and tag name.
 * │   │           Only serials have complete and abandoned entries.
 * │   │           entry: latest post of a tag in the category (highest number in the title, see MclTitle::is_newer)
 * │   │           tag (ID), post (ID), title, date ("Y-m-d H:i:s"), link
 * │   ├── daily   string Sums of mcl_number per day from first_day to the last post: "3,0,0,12"
 * │   └── hourly  int[]  Sums of mcl_number per hour 0..23
 * ├── tags        object[] Tags with posts, key is the ID, sorted by total (highest first)
 * │   └── id, name (", " instead of "--"), slug, link, total (sum of mcl_number), cats ([category ID => sum])
 * └── milestones  object[] date, title, link, parts: [["mcl", 2500], ["years", 3], ["posts", 2500], ["count", 812]]
 *
 * The JSON only contains ASCII characters (\u00f6), so WordPress doesn't check the long query for invalid characters.
 *
 * Posts without mcl_number field are not part of the data. An invalid mcl_number ("", "1.5", "-1", text) counts 1,
 * 0 stays 0: the post is only listed (consumed before the log started), it doesn't count in the statistics.
 */
class MclData
{

    const OPTION = 'mcl_data';
    const META_KEY = 'mcl_number';
    // Table with the status of serials per tag and category, running serials have no row
    const STATUS_TABLE = 'mcl_status';
    const RUNNING = 0;
    const COMPLETE = 1;
    const ABANDONED = 2;
    // Status => key of the HTML anchors
    const STATES = [self::RUNNING => 'ongoing', self::COMPLETE => 'complete', self::ABANDONED => 'abandoned'];
    // A milestone every ... mcl_number and posts
    const MILESTONE_STEP = 2500;

    private static $data = null;
    private static $stale = false;
    // Measurements of the last build, for the tab "Tools" of the settings
    private static $measurements = [];

    public static function get(): object
    {
        if (self::$stale) {
            return self::rebuild();
        }

        if (self::$data === null) {
            $json = get_option(self::OPTION);
            $data = is_string($json) ? self::decode($json) : null;
            self::$data = $data && ($data->version ?? '') === MCL_VERSION ? $data : self::rebuild();
        }

        return self::$data;
    }

    // Categories and tags with their ID as key
    private static function decode(string $json): ?object
    {
        $data = json_decode($json);

        if (!is_object($data) || !isset($data->categories, $data->tags)) {
            return null;
        }

        $data->categories = array_column($data->categories, null, 'id');
        $data->tags = array_column($data->tags, null, 'id');

        foreach ($data->tags as $tag) {
            $tag->cats = (array) $tag->cats;
        }

        return $data;
    }

    // The data is rebuilt once at the end of the request, also when there are many changes (bulk edit)
    public static function invalidate(): void
    {
        if (!self::$stale) {
            self::$stale = true;
            add_action('shutdown', [self::class, 'rebuild_when_stale'], 0);
        }
    }

    public static function rebuild_when_stale(): void
    {
        if (self::$stale) {
            self::rebuild();
        }
    }

    public static function rebuild(): object
    {
        self::$stale = false;
        $start = microtime(true);
        $json = wp_json_encode(self::build(), JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        $built = microtime(true);

        update_option(self::OPTION, $json, false);

        self::$measurements['build_seconds'] = $built - $start;
        self::$measurements['save_seconds'] = microtime(true) - $built;
        self::$measurements['size'] = strlen($json);
        self::$data = self::decode($json);

        return self::$data;
    }

    /**
     * @return array query_seconds (until the first post), rows, build_seconds (with the query), save_seconds, size
     */
    public static function measurements(): array
    {
        return self::$measurements;
    }

    public static function state_label(int $status): string
    {
        $labels = [
            self::RUNNING => __('Running', 'media-consumption-log'),
            self::COMPLETE => __('Complete', 'media-consumption-log'),
            self::ABANDONED => __('Abandoned', 'media-consumption-log'),
        ];

        return $labels[$status];
    }

    // Entries of a category in all lists
    public static function count(object $category): int
    {
        return array_sum(array_map('count', $category->lists));
    }

    // First letter of a tag name for the lists: "A" to "Z", everything else "#"
    public static function letter(string $name): string
    {
        return preg_match('/^[a-z]/i', $name) ? strtoupper($name[0]) : '#';
    }

    // Tag names are saved with HTML entities ("&amp;") and "--" instead of a comma
    public static function tag_name(string $name): string
    {
        return MclCommaInTags::replace(wp_specialchars_decode($name, ENT_QUOTES));
    }

    // Hooks of the posts and terms

    public static function save_post($post_id, WP_Post $post): void
    {
        if ($post->post_type != 'post' || empty(wp_get_post_categories($post_id))) {
            return;
        }

        // One monitored category is enough, the post can also be in other categories
        $types = MclSettings::post_types($post_id);

        // Not (or not anymore) in a monitored category
        if (empty($types)) {
            if (delete_post_meta($post_id, self::META_KEY) && $post->post_status == 'publish') {
                self::invalidate();
            }

            return;
        }

        if ($post->post_status == 'publish') {
            self::set_mcl_number($post, in_array('serial', $types, true));
            self::invalidate();
        }
    }

    // mcl_number from the title, when it isn't set. Empty when it is not clear, the post check lists the post.
    // A post of a recurring or non serial category is one part.
    private static function set_mcl_number(WP_Post $post, bool $serial): void
    {
        $mcl_number = get_post_meta($post->ID, self::META_KEY, true);

        if (!is_numeric($mcl_number) || $mcl_number < 0) {
            update_post_meta($post->ID, self::META_KEY, $serial ? (MclTitle::mcl_number($post->post_title, MclSettings::is_half_steps_post($post->ID)) ?? '') : 1);
        }
    }

    public static function transition_post_status($new_status, $old_status, $post): void
    {
        if ($old_status == 'publish' && $new_status != 'publish' && self::is_monitored_post($post)) {
            self::invalidate();
        }
    }

    public static function before_delete_post($post_id): void
    {
        $post = get_post($post_id);

        if ($post && $post->post_status == 'publish' && self::is_monitored_post($post)) {
            self::invalidate();
        }
    }

    public static function term_changed($term_id, $tt_id, $taxonomy): void
    {
        if ($taxonomy == 'post_tag' || ($taxonomy == 'category' && MclSettings::type($term_id) !== null)) {
            self::invalidate();
        }
    }

    // Only posts with mcl_number are part of the data
    private static function is_monitored_post(WP_Post $post): bool
    {
        return $post->post_type == 'post' && metadata_exists('post', $post->ID, self::META_KEY);
    }

    // Building the data

    private static function build(): object
    {
        $data = (object) [
            'version' => MCL_VERSION,
            'first_day' => null,
            'categories' => [],
            'tags' => [],
            'milestones' => [],
        ];

        foreach (MclSettings::categories() as $category) {
            $data->categories[$category->term_id] = (object) [
                'id' => (int) $category->term_id,
                'name' => wp_specialchars_decode($category->name, ENT_QUOTES),
                'slug' => $category->slug,
                'type' => MclSettings::type($category->term_id),
                'lists' => [self::RUNNING => [], self::COMPLETE => [], self::ABANDONED => []],
                'daily' => '',
                'hourly' => array_fill(0, 24, 0),
            ];
        }

        self::$measurements = ['query_seconds' => 0, 'rows' => 0];

        if (empty($data->categories)) {
            return self::as_lists($data);
        }

        // Read before the posts are streamed, no other query is possible meanwhile
        MclSettings::keyword('other_separator');

        $latest = [];      // [category][tag] => [order key, row]
        $tags = [];        // [tag] => row of the first post
        $tag_totals = [];  // [tag] => sum, every post once
        $tag_sums = [];    // [tag][category] => sum
        $daily = [];       // [category]["Y-m-d"] => sum
        $hourly = [];      // [category][hour] => sum
        $milestones = [];  // [row, parts]
        $milestone = ['posts' => 0, 'mcl' => 0, 'next_mcl' => 0, 'next_posts' => 0, 'years' => 1, 'next_year' => null];
        $post_id = null;
        $start = microtime(true);

        // One row per post, category and tag, sorted by date
        foreach (self::query(array_keys($data->categories)) as $row) {
            if (self::$measurements['rows']++ == 0) {
                self::$measurements['query_seconds'] = microtime(true) - $start;
                $data->first_day = substr($row->post_date, 0, 10);
            }

            $cat_id = (int) $row->cat_id;

            // First row of a post: milestones and the number of the title
            if ($row->ID !== $post_id) {
                $post_id = $row->ID;
                $mcl = ctype_digit(trim((string) $row->mcl)) ? (int) $row->mcl : 1;
                $order_key = MclTitle::order_key($row->post_title);
                $counted = [];
                $parts = self::milestone($milestone, $row, $mcl);

                if ($parts) {
                    $milestones[] = [$row, $parts];
                }
            }

            // Every post once per category, also with several tags
            if (!isset($counted["cat{$cat_id}"])) {
                $counted["cat{$cat_id}"] = true;
                $day = substr($row->post_date, 0, 10);
                $hour = (int) substr($row->post_date, 11, 2);
                $daily[$cat_id][$day] = ($daily[$cat_id][$day] ?? 0) + $mcl;
                $hourly[$cat_id][$hour] = ($hourly[$cat_id][$hour] ?? 0) + $mcl;
            }

            // Posts without tag only count for the statistics
            if ($row->tag_id === null) {
                continue;
            }

            $tag_id = (int) $row->tag_id;
            $tags[$tag_id] = $tags[$tag_id] ?? $row;
            $tag_sums[$tag_id][$cat_id] = ($tag_sums[$tag_id][$cat_id] ?? 0) + $mcl;

            if (!isset($counted["tag{$tag_id}"])) {
                $counted["tag{$tag_id}"] = true;
                $tag_totals[$tag_id] = ($tag_totals[$tag_id] ?? 0) + $mcl;
            }

            if (!isset($latest[$cat_id][$tag_id]) || MclTitle::is_newer($order_key, $latest[$cat_id][$tag_id][0])) {
                $latest[$cat_id][$tag_id] = [$order_key, $row];
            }
        }

        if ($post_id === null) {
            return self::as_lists($data);
        }

        // Days from the first to the last post, missing days are 0
        $days = array_fill_keys(self::days($data->first_day, substr($row->post_date, 0, 10)), 0);

        foreach ($data->categories as $id => $category) {
            $category->daily = implode(',', array_replace($days, $daily[$id] ?? []));
            $category->hourly = array_replace($category->hourly, $hourly[$id] ?? []);
        }

        self::prime_permalinks(array_merge(array_column($milestones, 0), ...array_map(fn($by_tag) => array_column($by_tag, 1), array_values($latest))));

        foreach ($tags as $tag_id => $row) {
            // Enough fields for get_term_link(), so no query is necessary
            $term = (object) ['term_id' => $tag_id, 'name' => $row->tag_name, 'slug' => $row->tag_slug, 'term_taxonomy_id' => (int) $row->tag_tt_id, 'taxonomy' => 'post_tag'];
            $link = get_term_link($term, 'post_tag');

            $data->tags[$tag_id] = (object) [
                'id' => $tag_id,
                'name' => self::tag_name($row->tag_name),
                'slug' => $row->tag_slug,
                'link' => is_wp_error($link) ? '' : $link,
                'total' => $tag_totals[$tag_id],
                'cats' => $tag_sums[$tag_id],
            ];
        }

        uasort($data->tags, fn($a, $b) => $b->total <=> $a->total);

        foreach ($latest as $cat_id => $by_tag) {
            $category = $data->categories[$cat_id];

            foreach ($by_tag as $tag_id => [, $row]) {
                // The status is only used for serials, all other categories only have running entries
                $status = $category->type == 'serial' && isset($category->lists[(int) $row->status]) ? (int) $row->status : self::RUNNING;
                $category->lists[$status][] = (object) [
                    'tag' => $tag_id,
                    'post' => (int) $row->ID,
                    'title' => $row->post_title,
                    'date' => $row->post_date,
                    'link' => get_permalink(self::post($row)),
                ];
            }

            foreach ($category->lists as &$list) {
                usort($list, fn($a, $b) => self::compare_entries($data->tags[$a->tag]->name, $data->tags[$b->tag]->name));
            }

            unset($list);
        }

        foreach ($milestones as [$row, $parts]) {
            $data->milestones[] = (object) ['date' => $row->post_date, 'title' => $row->post_title, 'link' => get_permalink(self::post($row)), 'parts' => $parts];
        }

        return self::as_lists($data);
    }

    // Categories and tags as JSON arrays, the order stays (MclData::decode adds the keys again)
    private static function as_lists(object $data): object
    {
        $data->categories = array_values($data->categories);
        $data->tags = array_values($data->tags);

        return $data;
    }

    // Sorted by letter ("#" first), then by name
    private static function compare_entries(string $a, string $b): int
    {
        return strcmp(self::letter($a), self::letter($b)) ?: strcmp($a, $b);
    }

    /**
     * Milestones reached with this post: every 2500 mcl_number, every year since the first post and every 2500 posts.
     * Without a mcl_number milestone the current sum is added.
     *
     * @param array $state Counters, updated
     * @return array[] Parts of the milestone, empty when none was reached
     */
    private static function milestone(array &$state, object $row, int $mcl): array
    {
        $parts = [];
        $state['posts']++;
        $state['mcl'] += $mcl;

        if ($state['next_year'] === null) {
            $state['next_year'] = (new DateTime($row->post_date))->modify('+1 year');
        }

        // Posts with mcl_number 0 at the start do not reach the first milestone
        $mcl_reached = $state['mcl'] > 0 && $state['next_mcl'] <= $state['mcl'];

        if ($mcl_reached) {
            $parts[] = ['mcl', max(1, $state['next_mcl'])];
            $state['next_mcl'] += self::MILESTONE_STEP;
        }

        if ($row->post_date >= $state['next_year']->format('Y-m-d H:i:s')) {
            $parts[] = ['years', $state['years']++];
            $state['next_year']->modify('+1 year');
        }

        if ($state['next_posts'] <= $state['posts']) {
            $parts[] = ['posts', $state['posts']];
            $state['next_posts'] += self::MILESTONE_STEP;
        }

        if ($parts && !$mcl_reached) {
            $parts[] = ['count', $state['mcl']];
        }

        return $parts;
    }

    // ["2026-12-30", "2026-12-31", "2027-01-01"]
    public static function days(string $from, string $to): array
    {
        $days = [];

        for ($day = new DateTime($from); ($key = $day->format('Y-m-d')) <= $to; $day->modify('+1 day')) {
            $days[] = $key;
        }

        return $days;
    }

    /**
     * Published posts of the categories with mcl_number, category, tag and status of the tag in the category.
     * Only the columns needed for the data and get_permalink().
     */
    private static function query(array $cat_ids): iterable
    {
        global $wpdb;

        $cat_ids = implode(',', array_map('intval', $cat_ids));
        $meta_key = self::META_KEY;
        $status_table = $wpdb->prefix . self::STATUS_TABLE;

        return self::rows("
            SELECT p.ID, p.post_date, p.post_title, p.post_name, p.post_type, p.post_status, p.post_parent, p.post_author,
                   pm.meta_value AS mcl,
                   cat_tt.term_id AS cat_id,
                   tag.term_id AS tag_id, tag.name AS tag_name, tag.slug AS tag_slug, tag_tt.term_taxonomy_id AS tag_tt_id,
                   IFNULL(status.status, 0) AS status
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '{$meta_key}'
            INNER JOIN {$wpdb->term_relationships} cat_tr ON cat_tr.object_id = p.ID
            INNER JOIN {$wpdb->term_taxonomy} cat_tt ON cat_tt.term_taxonomy_id = cat_tr.term_taxonomy_id
                                                    AND cat_tt.taxonomy = 'category'
                                                    AND cat_tt.term_id IN ({$cat_ids})
            LEFT JOIN ({$wpdb->term_relationships} tag_tr
                       INNER JOIN {$wpdb->term_taxonomy} tag_tt ON tag_tt.term_taxonomy_id = tag_tr.term_taxonomy_id
                                                               AND tag_tt.taxonomy = 'post_tag'
                       INNER JOIN {$wpdb->terms} tag ON tag.term_id = tag_tt.term_id)
                   ON tag_tr.object_id = p.ID
            LEFT JOIN {$status_table} status ON status.tag_id = tag.term_id AND status.cat_id = cat_tt.term_id
            WHERE p.post_type = 'post'
              AND p.post_status = 'publish'
            ORDER BY p.post_date, p.ID
        ");
    }

    // Rows one by one without loading all of them into the memory (mysqli), with other database drivers by $wpdb
    private static function rows(string $sql): iterable
    {
        global $wpdb;

        $dbh = $wpdb->dbh;
        $result = $dbh instanceof mysqli ? $dbh->query($sql, MYSQLI_USE_RESULT) : false;

        if (!$result instanceof mysqli_result) {
            yield from $wpdb->get_results($sql);
        } else {
            $wpdb->num_queries++;

            while ($row = $result->fetch_object()) {
                yield $row;
            }

            $result->free();
        }
    }

    // Post object for get_permalink(), without query
    private static function post(object $row): WP_Post
    {
        return new WP_Post((object) [
            'ID' => (int) $row->ID,
            'post_date' => $row->post_date,
            'post_title' => $row->post_title,
            'post_name' => $row->post_name,
            'post_type' => $row->post_type,
            'post_status' => $row->post_status,
            'post_parent' => (int) $row->post_parent,
            'post_author' => $row->post_author,
            'filter' => 'raw',
        ]);
    }

    // With %category% in the permalink structure get_permalink() needs the categories, one query for all posts
    private static function prime_permalinks(array $rows): void
    {
        if (str_contains((string) get_option('permalink_structure'), '%category%')) {
            update_object_term_cache(array_unique(array_map(fn($row) => (int) $row->ID, $rows)), 'post');
        }
    }
}
