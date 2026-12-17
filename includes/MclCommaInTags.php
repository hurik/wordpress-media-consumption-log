<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

defined('ABSPATH') || exit;

// Tags can't contain commas, so "--" is used in the tag name and shown as ", " (frontend filters)
class MclCommaInTags
{

    public static function replace(string $name): string
    {
        return str_replace('--', ', ', $name);
    }

    public static function tag($tag)
    {
        if ($tag instanceof WP_Term && $tag->taxonomy == 'post_tag') {
            $tag->name = self::replace($tag->name);
        }

        return $tag;
    }

    public static function tags($tags)
    {
        return is_array($tags) ? array_map([self::class, 'tag'], $tags) : $tags;
    }
}
