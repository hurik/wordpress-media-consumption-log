<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

// Admin page Quick Post: the next post of a running serial with one click, forms for new posts
class MclQuickPost
{

    // AJAX: publishes the next post of a serial (buttons in "Next Post")
    public static function ajax_next(): void
    {
        MclAdmin::check_ajax_permission();

        $title = MclTitle::clean(wp_unslash((string) ($_POST['title'] ?? '')));
        $tag_id = absint($_POST['tag_id'] ?? 0);
        $cat_id = absint($_POST['cat_id'] ?? 0);

        if ($title !== '' && $cat_id && term_exists($tag_id, 'post_tag')) {
            wp_insert_post(wp_slash([
                'post_title' => $title,
                'post_status' => 'publish',
                'tags_input' => [$tag_id],
                'post_category' => [$cat_id],
            ]));
        }

        // The page is loaded again after the answer
        MclData::rebuild_when_stale();
        wp_send_json_success();
    }

    // AJAX: publishes a post from the form of a category
    public static function ajax_new(): void
    {
        MclAdmin::check_ajax_permission();

        $cat_id = absint($_POST['cat_id'] ?? 0);
        // Without extra spaces, otherwise the next posts would copy them
        $title = MclTitle::clean(wp_unslash((string) ($_POST['title'] ?? '')));
        $tag = trim(wp_unslash((string) ($_POST['tag'] ?? '')));

        if ($title === '' || !$cat_id) {
            wp_send_json_error(__('Title can\'t be empty!', 'media-consumption-log'));
        }

        // Without tag the title is the tag, for serials without the number
        if ($tag === '') {
            $tag = str_replace(', ', '--', MclSettings::type($cat_id) == 'serial' ? MclTitle::without_number($title) : $title);
        }

        $post_id = wp_insert_post(wp_slash([
            'post_title' => $title,
            'post_content' => wp_unslash((string) ($_POST['text'] ?? '')),
            'post_status' => 'publish',
            'tags_input' => $tag,
            'post_category' => [$cat_id],
        ]));

        MclData::rebuild_when_stale();
        wp_send_json_success(metadata_exists('post', $post_id, MclData::META_KEY) && get_post_meta($post_id, MclData::META_KEY, true) === '' ? MclAdmin::unclear_message() : null);
    }

    public static function page(): void
    {
        MclAdmin::check_page_permission();

        $data = MclData::get();

        if (empty($data->categories)) {
            MclAdmin::nothing_here(__('Quick Post', 'media-consumption-log'));
            return;
        }

        $groups = ['serial' => [], 'recurring' => [], 'non_serial' => []];

        foreach ($data->categories as $category) {
            $groups[$category->type][] = $category;
        }

        MclAdmin::page_start(__('Quick Post', 'media-consumption-log'));
        self::navigation($groups);
        self::recently_published();

        foreach ($groups['serial'] as $category) {
            self::form($category, false);
            self::running_table($data, $category, fn($entry) => self::serial_cells($entry, $category));
        }

        foreach ($groups['recurring'] as $category) {
            self::form($category, true);
            self::running_table($data, $category, fn($entry) => self::recurring_cells($entry, $category, $data->tags[$entry->tag]->name));
        }

        foreach ($groups['non_serial'] as $category) {
            self::form($category, true);
        }

        MclAdmin::page_end();
    }

    private static function navigation(array $groups): void
    {
        $titles = ['serial' => __('Serials', 'media-consumption-log'), 'recurring' => __('Recurring', 'media-consumption-log')];
        ?>
        <br />
        <table class="widefat striped">
            <colgroup><col width="1%"><col width="99%"></colgroup>
            <thead>
                <tr>
                    <th><strong><?php esc_html_e('Category', 'media-consumption-log'); ?></strong></th>
                    <th><strong><?php esc_html_e('Quick Navigation', 'media-consumption-log'); ?></strong></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($titles as $type => $title) { ?>
                    <?php if (!empty($groups[$type])) { ?>
                        <tr><th colspan="2"><strong><?php echo esc_html($title); ?></strong></th></tr>
                    <?php } ?>
                    <?php foreach ($groups[$type] as $category) { ?>
                        <?php $anchor = MclHtml::anchor($category->slug); ?>
                        <tr>
                            <th nowrap valign="top"><a href="#<?php echo esc_attr($anchor); ?>"><?php echo esc_html($category->name); ?></a></th>
                            <td><?php echo empty($category->lists[MclData::RUNNING]) ? '-' : MclHtml::letter_nav(self::letters($category), "{$anchor}-", ' ❘ '); ?></td>
                        </tr>
                    <?php } ?>
                <?php } ?>
                <?php if (!empty($groups['non_serial'])) { ?>
                    <tr><th colspan="2"><strong><?php esc_html_e('Non serials', 'media-consumption-log'); ?></strong></th></tr>
                    <tr>
                        <td colspan="2">
                            <?php echo implode(' ❘ ', array_map(fn($category) => '<a href="#' . esc_attr(MclHtml::anchor($category->slug)) . '">' . esc_html($category->name) . '</a>', $groups['non_serial'])); ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
        <?php
    }

    // The last five posts
    private static function recently_published(): void
    {
        ?>
        <br />
        <table class="widefat striped">
            <thead><tr><th><strong><?php esc_html_e('Recently Published', 'media-consumption-log'); ?></strong></th></tr></thead>
            <tbody>
                <?php foreach (get_posts(['numberposts' => 5]) as $post) { ?>
                    <tr><td><?php echo self::post_link(get_permalink($post), $post->post_title, $post->post_title, $post->ID); ?></td></tr>
                <?php } ?>
            </tbody>
        </table>
        <?php
    }

    // Form for a new post, the tag of a serial comes from the title
    private static function form(object $category, bool $with_tag): void
    {
        $id = "mcl_{$category->id}";
        ?>
        <h3 id="<?php echo esc_attr(MclHtml::anchor($category->slug)); ?>"><?php echo esc_html($category->name); ?></h3><hr />
        <div class="mcl_css_quick_post_new" data-cat="<?php echo $category->id; ?>">
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="<?php echo $id; ?>_title"><?php esc_html_e('Title', 'media-consumption-log'); ?> *</label></th>
                    <td><input type="text" id="<?php echo $id; ?>_title" name="title" class="large-text"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="<?php echo $id; ?>_text"><?php esc_html_e('Text', 'media-consumption-log'); ?></label></th>
                    <td><textarea id="<?php echo $id; ?>_text" name="text" rows="4" class="large-text"></textarea></td>
                </tr>
                <?php if ($with_tag) { ?>
                    <tr>
                        <th scope="row"><label for="<?php echo $id; ?>_tag"><?php esc_html_e('Tag', 'media-consumption-log'); ?></label></th>
                        <td><input type="text" id="<?php echo $id; ?>_tag" name="tag" class="large-text"></td>
                    </tr>
                <?php } ?>
            </table>
            <p class="mcl_css_right"><button type="button" class="button button-primary button-large mcl_css_publish"><?php esc_html_e('Publish', 'media-consumption-log'); ?></button></p>
        </div>
        <?php
    }

    private static function letters(object $category): array
    {
        return MclHtml::by_letter($category->lists[MclData::RUNNING], MclData::get()->tags);
    }

    /**
     * Running serials (or recurring) of a category sorted by letter
     *
     * @param callable $cells Cells "Next Post" and "Last Post" of an entry
     */
    private static function running_table(object $data, object $category, callable $cells): void
    {
        if (empty($category->lists[MclData::RUNNING])) {
            return;
        }

        $letters = self::letters($category);
        $anchor = MclHtml::anchor($category->slug);
        ?>
        <br />
        <div><?php echo MclHtml::letter_nav($letters, "{$anchor}-", ' ❘ '); ?></div><br />
        <table class="widefat striped mcl_css_<?php echo $category->type; ?>">
            <thead>
                <tr>
                    <th></th>
                    <th><strong><?php esc_html_e('Next Post', 'media-consumption-log'); ?></strong></th>
                    <th><strong><?php esc_html_e('Last Post', 'media-consumption-log'); ?></strong></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($letters as $letter => $entries) { ?>
                    <?php foreach ($entries as $i => $entry) { ?>
                        <tr<?php if ($i == 0) { ?> id="<?php echo esc_attr($anchor . '-' . strtolower($letter)); ?>"<?php } ?>>
                            <th nowrap valign="top"><?php if ($i == 0) { echo esc_html($letter); } ?></th>
                            <?php echo $cells($entry); ?>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
        <?php
    }

    // Buttons for the next posts and the last post without the serial name
    private static function serial_cells(object $entry, object $category): string
    {
        return '<td>' . self::next_posts($entry, $category) . '</td>'
            . '<td>' . self::post_link($entry->link, $entry->title, MclTitle::number_only($entry->title), $entry->post) . ' (' . self::date_time($entry->date) . ')</td>';
    }

    // Link to a new post with the same title and the last post
    private static function recurring_cells(object $entry, object $category, string $title): string
    {
        return '<td><a href="' . esc_url(self::new_post_url($title, $entry->tag, $category->id)) . '">' . esc_html($title) . '</a></td>'
            . '<td>' . self::post_link($entry->link, $entry->title, $entry->title, $entry->post) . '<br>' . self::date_time($entry->date) . '</td>';
    }

    private static function post_link(string $url, string $title, string $text, int $post_id): string
    {
        return '<a href="' . esc_url($url) . '" title="' . esc_attr($title) . '">' . esc_html($text) . '</a>'
            . ' (<a href="' . esc_url(admin_url("post.php?post={$post_id}&action=edit")) . '">' . esc_html__('Edit', 'media-consumption-log') . '</a>)';
    }

    private static function date_time(string $date): string
    {
        $date = new DateTime($date);

        return esc_html($date->format(MclSettings::text('statistics_daily_date_format')) . ', ' . $date->format(get_option('time_format')));
    }

    // Editor with title, tag and category (MclAdmin::prepare_new_post)
    private static function new_post_url(string $title, int $tag_id, int $cat_id): string
    {
        return admin_url('post-new.php?' . http_build_query(['post_title' => $title, 'tag' => $tag_id, 'category' => $cat_id]));
    }

    // Buttons for the next number and the next two numbers, the "to" link opens the editor
    private static function next_posts(object $entry, object $category): string
    {
        $parts = MclTitle::parse($entry->title);
        $title = count($parts) == 3 ? $parts[0] . $parts[1] : rtrim($parts[0]);
        $last = end($parts);
        $and = MclSettings::keyword('other_and');
        $to = MclSettings::keyword('other_to');
        $links = fn($next, $next_and, $next_to, $to_suffix) => self::next_post_links($entry, $category, $title, $next, $next_and, $next_to, $to_suffix);

        preg_match_all('/[a-zA-Z]+/', $last, $prefixes);
        preg_match_all('/\d+\.\d+|\d+/', $last, $numbers);
        $prefixes = $prefixes[0];
        $numbers = $numbers[0];

        // Numbers with prefixes like "S01E05": every number can be the next one ("S01E06", "S02E01"), leading zeros stay
        if (count($prefixes) == count($numbers) && count($prefixes) > 1) {
            $next_links = [];

            for ($i = count($numbers) - 1; $i >= 0; $i--) {
                $next = '';

                foreach ($numbers as $j => $value) {
                    $next .= $prefixes[$j] . str_pad($i == $j ? $value + 1 : ($i < $j ? 1 : $value), strlen($value), '0', STR_PAD_LEFT);
                }

                $next_links[] = $links($next, $next . $and . self::increment_last_number($next), $next . $to . preg_replace('/\d+$/', '', $next), 'X');
            }

            return $title . ' ' . implode(' ❚ ', $next_links);
        }

        // Serials with half steps (settings tab "Half steps"): "12" => "12.5", "12.5" => "13"
        if (MclSettings::is_half_steps($entry->tag, $category->id)) {
            $next = floor(floatval($last) * 2) / 2 + 0.5;

            return $title . ' ' . $links($next, $next . $and . ($next + 0.5), $next . $to, ' X');
        }

        $next = intval($last) + 1;

        return $title . ' ' . $links($next, $next . $and . ($next + 1), $next . $to, ' X');
    }

    private static function next_post_links(object $entry, object $category, string $title, $next, string $next_and, string $next_to, string $to_suffix): string
    {
        $button = fn($number) => '<button type="button" class="button-link mcl_css_quick_post" data-title="' . esc_attr("{$title} {$number}") . "\" data-tag=\"{$entry->tag}\" data-cat=\"{$category->id}\"><strong>" . esc_html($number) . '</strong></button>';

        return $button($next) . ' ❘ ' . $button($next_and) . ' ❘ '
            . '<a href="' . esc_url(self::new_post_url("{$title} {$next_to}", $entry->tag, $category->id)) . '"><strong>' . esc_html($next_to . $to_suffix) . '</strong></a>';
    }

    // "S01E09" => "S01E10", leading zeros stay
    private static function increment_last_number(string $number): string
    {
        return preg_replace_callback('/([a-zA-Z])(\d+)$/', fn($matches) => $matches[1] . str_pad($matches[2] + 1, strlen($matches[2]), '0', STR_PAD_LEFT), $number);
    }
}
