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

/**
 * Measurements of "Rebuild data" (MclSettings::rebuild_data), shown in the tab "Tools"
 *
 * @var float       $seconds            Duration of the rebuild
 * @var array       $build              MclData::get_last_build: query_seconds, rows, build_seconds, save_seconds, size
 * @var int         $tags               Tags with posts
 * @var int         $categories         Monitored categories
 * @var int         $queries            Database queries of the rebuild
 * @var int         $memory_before      Memory before the rebuild (bytes)
 * @var int         $memory_after       Memory after the rebuild (bytes)
 * @var int         $peak_memory        Peak memory (bytes), of the rebuild when $peak_reset, else of the request
 * @var bool        $peak_reset
 * @var int         $memory_limit       WP_MEMORY_LIMIT (bytes)
 * @var string      $php_memory_limit   memory_limit of PHP
 * @var float|null  $cpu_user           CPU time in user mode, null without getrusage()
 * @var float|null  $cpu_system         CPU time in system mode
 * @var string      $php_version
 * @var bool        $opcache
 * @var string      $max_execution_time
 * @var string      $db_version
 */
$s = fn($value) => sprintf(__('%s seconds', 'media-consumption-log'), number_format_i18n($value, 3));
$sections = [
    __('Duration', 'media-consumption-log') => [
        __('Total', 'media-consumption-log') => $s($seconds),
        __('Read posts from the database', 'media-consumption-log') => $s($build['query_seconds']),
        __('Calculate the data', 'media-consumption-log') => $s($build['build_seconds'] - $build['query_seconds']),
        __('Save the data', 'media-consumption-log') => $s($build['save_seconds']),
    ],
    __('Data', 'media-consumption-log') => [
        __('Posts read from the database', 'media-consumption-log') => number_format_i18n($build['rows']),
        __('Monitored categories', 'media-consumption-log') => number_format_i18n($categories),
        __('Tags', 'media-consumption-log') => number_format_i18n($tags),
        __('Size of the saved data', 'media-consumption-log') => size_format($build['size'], 2),
    ],
    __('Database', 'media-consumption-log') => [
        __('Queries', 'media-consumption-log') => number_format_i18n($queries),
        __('Server', 'media-consumption-log') => $db_version,
    ],
    'PHP' => [
        __('Memory before / after', 'media-consumption-log') => size_format($memory_before, 2) . " / " . size_format($memory_after, 2),
        ($peak_reset ? __('Peak memory of the rebuild', 'media-consumption-log') : __('Peak memory of the request', 'media-consumption-log')) => sprintf(__('%1$s of %2$s (%3$s%%)', 'media-consumption-log'), size_format($peak_memory, 2), size_format($memory_limit, 2), round($peak_memory / $memory_limit * 100)),
        __('Memory limit (WordPress / PHP)', 'media-consumption-log') => size_format($memory_limit) . " / " . ($php_memory_limit == -1 ? __('unlimited', 'media-consumption-log') : $php_memory_limit),
        __('CPU time (user / system)', 'media-consumption-log') => $cpu_user === null ? '–' : $s($cpu_user) . " / " . $s($cpu_system),
        __('Version', 'media-consumption-log') => $php_version . ($opcache ? ', OPcache' : ''),
        __('Max execution time', 'media-consumption-log') => $max_execution_time == 0 ? __('unlimited', 'media-consumption-log') : $s($max_execution_time),
    ],
];
?>
<div class="notice notice-success inline"><p><?php esc_html_e('Rebuilding data done!', 'media-consumption-log'); ?></p></div>
<table class="widefat striped mcl_css_rebuild_result">
    <?php foreach ($sections as $section => $rows) { ?>
        <tbody>
            <tr><th colspan="2"><strong><?php echo esc_html($section); ?></strong></th></tr>
            <?php foreach ($rows as $label => $value) { ?>
                <tr>
                    <td><?php echo esc_html($label); ?></td>
                    <td><?php echo esc_html($value); ?></td>
                </tr>
            <?php } ?>
        </tbody>
    <?php } ?>
</table>
