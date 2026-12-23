<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

// Options of the plugin, the names are the same since version 1, so old installations keep their settings
class MclSettings
{

    const PREFIX = 'mcl_setting_';
    const UNIT_PREFIX = 'mcl_unit_';
    // Tag and category combinations which count half steps: ["<tag id>-<category id>", ...]
    const HALF_STEPS = 'mcl_setting_half_steps';
    const GROUP = 'mcl-settings-group';
    const UNITS_GROUP = 'mcl-settings-units-group';
    const HALF_STEPS_GROUP = 'mcl-settings-half-steps-group';
    // Type of a monitored category => option name without prefix
    const TYPES = [
        'serial' => 'monitored_categories_serials',
        'recurring' => 'monitored_categories_recurring',
        'non_serial' => 'monitored_categories_non_serials',
    ];

    // Values read in this request
    private static $cache = [];

    /**
     * Default values of the settings, the keys are the option names without "mcl_setting_"
     */
    public static function defaults(): array
    {
        return [
            'statistics_daily_count' => 31,
            'statistics_daily_date_format' => __('Y-m-d', 'media-consumption-log'),
            'statistics_monthly_count' => 12,
            'statistics_monthly_date_format' => __('Y-m', 'media-consumption-log'),
            'statistics_yearly_count' => 0,
            'statistics_average_consumption_development_max_delta' => 5.0,
            'statistics_most_consumed_count' => 10,
            'forgotten_min_days' => 91,
            'other_separator' => '-',
            'other_and' => __('and', 'media-consumption-log'),
            'other_to' => __('to', 'media-consumption-log'),
        ];
    }

    private static function cached(string $key, callable $read)
    {
        if (!array_key_exists($key, self::$cache)) {
            self::$cache[$key] = $read();
        }

        return self::$cache[$key];
    }

    // Whole number >= 0, otherwise the default
    public static function count(string $name): int
    {
        return self::cached($name, function () use ($name) {
            $value = (string) get_option(self::PREFIX . $name);

            return ctype_digit($value) ? (int) $value : self::defaults()[$name];
        });
    }

    // Text, the default when empty
    public static function text(string $name): string
    {
        return self::cached($name, fn() => get_option(self::PREFIX . $name) ?: self::defaults()[$name]);
    }

    // Keyword inside of titles (separator, "and", "to") with a space on both sides: " - "
    public static function keyword(string $name): string
    {
        return ' ' . trim(self::text($name)) . ' ';
    }

    // Number >= 0, otherwise the default
    public static function number(string $name): float
    {
        $value = get_option(self::PREFIX . $name);

        return is_numeric($value) && $value >= 0 ? (float) $value : self::defaults()[$name];
    }

    /**
     * Monitored categories with their type, the first type wins when a category is in more than one
     *
     * @return string[] category id => serial, recurring or non_serial
     */
    public static function category_types(): array
    {
        return self::cached('category_types', function () {
            $types = [];

            foreach (self::TYPES as $type => $option) {
                foreach (self::ids(get_option(self::PREFIX . $option)) as $id) {
                    $types[$id] = $types[$id] ?? $type;
                }
            }

            return $types;
        });
    }

    // serial, recurring, non_serial or null when the category is not monitored
    public static function type($cat_id): ?string
    {
        return self::category_types()[(int) $cat_id] ?? null;
    }

    // Types of the monitored categories of a post, empty when it isn't in a monitored category
    public static function post_types(int $post_id): array
    {
        return array_filter(array_map([self::class, 'type'], wp_get_post_categories($post_id)));
    }

    /**
     * Monitored categories of the types, sorted by name (the order of the statistics and their colors)
     *
     * @param string ...$types serial, recurring, non_serial, all without parameter
     * @return WP_Term[]
     */
    public static function categories(string ...$types): array
    {
        $ids = array_keys(array_filter(self::category_types(), fn($type) => empty($types) || in_array($type, $types, true)));

        return empty($ids) ? [] : get_categories(['hide_empty' => 0, 'include' => $ids]);
    }

    // Unit of a serial or recurring category ("Episodes"), the category name when not set
    public static function unit(int $cat_id, string $name): string
    {
        return get_option(self::UNIT_PREFIX . $cat_id) ?: $name;
    }

    // "2, 4,abc,43" => [2, 4, 43]
    public static function ids($value): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $value))));
    }

    /**
     * Serials which count half steps ("Chapter 12.5"): "to" counts every half step, Quick Post offers the next half step
     *
     * @return string[] "<tag id>-<category id>"
     */
    public static function half_steps(): array
    {
        return self::cached('half_steps', fn() => (array) get_option(self::HALF_STEPS, []));
    }

    public static function is_half_steps($tag_id, $cat_id): bool
    {
        return in_array($tag_id . '-' . $cat_id, self::half_steps(), true);
    }

    public static function is_half_steps_post(int $post_id): bool
    {
        foreach (wp_get_post_tags($post_id, ['fields' => 'ids']) as $tag_id) {
            foreach (wp_get_post_categories($post_id) as $cat_id) {
                if (self::is_half_steps($tag_id, $cat_id)) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function register(): void
    {
        foreach (self::TYPES as $option) {
            register_setting(self::GROUP, self::PREFIX . $option, ['sanitize_callback' => [self::class, 'sanitize_ids']]);
        }

        // The type of the default decides the sanitizing: whole number, number or text
        foreach (self::defaults() as $name => $default) {
            $sanitize = is_int($default) ? [self::class, 'sanitize_count'] : (is_float($default) ? [self::class, 'sanitize_number'] : 'sanitize_text_field');
            register_setting(self::GROUP, self::PREFIX . $name, ['sanitize_callback' => $sanitize]);
        }

        register_setting(self::HALF_STEPS_GROUP, self::HALF_STEPS, ['sanitize_callback' => [self::class, 'sanitize_half_steps']]);

        // Without query, this runs with every request of the admin area
        foreach (self::category_types() as $cat_id => $type) {
            if ($type != 'non_serial') {
                register_setting(self::UNITS_GROUP, self::UNIT_PREFIX . $cat_id, ['sanitize_callback' => 'sanitize_text_field']);
            }
        }
    }

    public static function sanitize_ids($value): string
    {
        return implode(',', self::ids($value));
    }

    public static function sanitize_count($value): string
    {
        $value = trim((string) $value);

        return ctype_digit($value) ? (string) (int) $value : '';
    }

    public static function sanitize_number($value): string
    {
        $value = trim((string) $value);

        return is_numeric($value) && $value >= 0 ? $value : '';
    }

    /**
     * Form of the tab "Half steps": the set serials, plus the one of the selects (add_tag, add_cat) or without the one
     * of the remove button (remove)
     */
    public static function sanitize_half_steps($value): array
    {
        $value = (array) $value;
        $remove = $value['remove'] ?? '';
        $tag_id = (int) ($value['add_tag'] ?? 0);
        $cat_id = (int) ($value['add_cat'] ?? 0);

        unset($value['add_tag'], $value['add_cat'], $value['remove']);

        if ($remove !== '') {
            $value = array_diff($value, [$remove]);
        } elseif ($tag_id && $cat_id) {
            $value[] = "{$tag_id}-{$cat_id}";
        }

        return array_values(array_unique(array_filter($value, fn($item) => is_string($item) && preg_match('/^\d+-\d+$/', $item))));
    }
}
