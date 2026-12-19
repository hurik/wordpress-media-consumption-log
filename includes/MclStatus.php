<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

// Shortcode [mcl]: lists of all serials, recurring and non serials
class MclStatus
{

    public static function shortcode(): string
    {
        MclHtml::enqueue(true);

        $data = MclData::get();
        $groups = self::groups($data);

        if (empty($groups)) {
            return '<p><strong>' . esc_html__('Nothing here yet!', 'media-consumption-log') . '</strong></p>';
        }

        ob_start();

        foreach ($groups as $group => [$label, $categories]) {
            self::navigation($group, $label, $categories);
        }

        foreach ($groups as $group => [$label, $categories]) {
            echo "\n\n", $group == 'non-serials' ? '<br />' : '', '<h4 id="', $group, '">', esc_html($label), '</h4><hr />';

            foreach ($categories as $category) {
                self::category($data, $category);
            }
        }

        echo "\n\n", MclHtml::back_to_top();

        return ob_get_clean();
    }

    /**
     * Groups with the categories which have entries, also used by the statistics
     *
     * @return array[] serials, recurring, non-serials => [label, categories]
     */
    public static function groups(object $data): array
    {
        $groups = [];
        $types = [
            'serials' => ['serial', __('Serials', 'media-consumption-log')],
            'recurring' => ['recurring', __('Recurring', 'media-consumption-log')],
            'non-serials' => ['non_serial', __('Non serials', 'media-consumption-log')],
        ];

        foreach ($types as $group => [$type, $label]) {
            $categories = array_filter($data->categories, fn($category) => $category->type == $type && MclData::count($category) > 0);

            if (!empty($categories)) {
                $groups[$group] = [$label, $categories];
            }
        }

        return $groups;
    }

    // Table with the letters of every category (and state of the serials)
    private static function navigation(string $group, string $label, array $categories): void
    {
        $serials = $group == 'serials';
        ?>
        <h4><a href="#<?php echo $group; ?>" style="font-size: 120%;"><?php echo esc_html($label); ?></a></h4>
        <table class="mcl_table">
            <colgroup><?php echo $serials ? '<col width="1%"><col width="1%"><col width="98%">' : '<col width="1%"><col width="98%">'; ?></colgroup>
            <thead>
                <tr>
                    <th nowrap><strong><?php esc_html_e('Category', 'media-consumption-log'); ?></strong></th>
                    <?php if ($serials) { ?><th nowrap><strong><?php esc_html_e('State', 'media-consumption-log'); ?></strong></th><?php } ?>
                    <th nowrap><strong><?php esc_html_e('Quick Navigation', 'media-consumption-log'); ?></strong></th>
                </tr>
            </thead>
            <tbody>
                <?php
                foreach ($categories as $category) {
                    $anchor = MclHtml::anchor($category->slug);
                    $category_link = '<strong><a href="#' . esc_attr($anchor) . '">' . esc_html($category->name) . '</a></strong>';

                    if (!$serials) {
                        echo '<tr><td nowrap>', $category_link, '</td><td>', MclHtml::letter_nav(self::letters($category, MclData::RUNNING), "{$anchor}-"), '</td></tr>';
                        continue;
                    }

                    // One row per state, the category only in the first row
                    foreach (MclData::STATES as $status => $key) {
                        if (!empty($category->lists[$status])) {
                            echo '<tr><td nowrap>', $category_link, '</td>',
                            '<td nowrap><a href="#', esc_attr("{$anchor}-{$key}"), '">', esc_html(MclData::state_label($status)), '</a></td>',
                            '<td>', MclHtml::letter_nav(self::letters($category, $status), "{$anchor}-{$key}-"), '</td></tr>';
                            $category_link = '';
                        }
                    }
                }
                ?>
            </tbody>
        </table>
        <?php
    }

    private static function letters(object $category, int $status): array
    {
        return MclHtml::by_letter($category->lists[$status], MclData::get()->tags);
    }

    private static function category(object $data, object $category): void
    {
        $anchor = MclHtml::anchor($category->slug);

        echo "\n\n", '<h5 id="', esc_attr($anchor), '">', esc_html($category->name), ' (', MclData::count($category), ')</h5><hr />';

        if ($category->type != 'serial') {
            self::table($data, $category, MclData::RUNNING, "{$anchor}-");
            return;
        }

        foreach (MclData::STATES as $status => $key) {
            if (!empty($category->lists[$status])) {
                echo "\n", '<h6 id="', esc_attr("{$anchor}-{$key}"), '">', esc_html(MclData::state_label($status)), ' (', count($category->lists[$status]), ')</h6>';
                self::table($data, $category, $status, "{$anchor}-{$key}-");
            }
        }
    }

    /**
     * Entries sorted by letter. Serials and recurring: name with link to the category, consumed count and the last post
     * (only running serials and recurring). Non serials: name with link to the post.
     */
    private static function table(object $data, object $category, int $status, string $anchor_prefix): void
    {
        $letters = self::letters($category, $status);
        $non_serial = $category->type == 'non_serial';
        $with_last = !$non_serial && $status == MclData::RUNNING;
        $widths = $non_serial ? ['1%', '99%'] : ($with_last ? ['1%', '98%', '1%', '1%'] : ['1%', '99%', '1%']);
        $category_url = get_category_link($category->id);
        ?>
        <div>
            <?php echo MclHtml::letter_nav($letters, $anchor_prefix); ?>
        </div><br />
        <table class="mcl_table">
            <colgroup><?php foreach ($widths as $width) { ?><col width="<?php echo $width; ?>"><?php } ?></colgroup>
            <thead>
                <tr>
                    <th></th>
                    <th><?php esc_html_e('Name', 'media-consumption-log'); ?></th>
                    <?php if (!$non_serial) { ?><th nowrap style="text-align:center;"><?php esc_html_e('Consumed', 'media-consumption-log'); ?></th><?php } ?>
                    <?php if ($with_last) { ?><th nowrap><?php esc_html_e('Last', 'media-consumption-log'); ?></th><?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php
                foreach ($letters as $letter => $entries) {
                    foreach ($entries as $i => $entry) {
                        $tag = $data->tags[$entry->tag];
                        $name = esc_html($tag->name);
                        $post_link = '<a href="' . esc_url($entry->link) . '" title="' . esc_attr($entry->title) . '">';

                        if ($i == 0) {
                            echo '<tr id="', esc_attr($anchor_prefix . strtolower($letter)), '"><th nowrap>', esc_html($letter), ' (', count($entries), ')</th>';
                        } else {
                            echo '<tr><th nowrap></th>';
                        }

                        if ($non_serial) {
                            echo '<td>', $post_link, $name, '</a></td></tr>';
                            continue;
                        }

                        echo '<td><a href="', esc_url(add_query_arg('tag', $tag->slug, $category_url)), '" title="', $name, '">', $name, '</a></td>',
                        '<td nowrap style="text-align:center;">', $tag->total != 0 ? $tag->cats[$category->id] : '-', '</td>',
                        $with_last ? '<td nowrap>' . $post_link . esc_html(MclTitle::last_consumed($entry->title)) . '</a></td>' : '',
                        '</tr>';
                    }
                }
                ?>
            </tbody>
        </table>
        <?php
    }
}
