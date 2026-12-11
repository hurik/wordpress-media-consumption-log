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

// Tags can't contain commas, so "--" is used in the tag name and shown as ", "
class MclCommaInTags
{

    public static function comma_tag_filter($tag)
    {
        if ($tag instanceof WP_Term && $tag->taxonomy == 'post_tag') {
            $tag->name = self::replace($tag->name);
        }

        return $tag;
    }

    public static function comma_tags_filter($tags)
    {
        return is_array($tags) ? array_map([self::class, 'comma_tag_filter'], $tags) : $tags;
    }

    public static function replace($string)
    {
        return str_replace('--', ', ', $string);
    }
}
