<?php

/*
  Plugin Name: Media Consumption Log
  Plugin URI: https://github.com/hurik/wordpress-media-consumption-log
  Description: This plugin helps you to keep track of the tv shows, movies, books, comics, games and other things you are consuming.
  Version: 3.1.2
  Requires at least: 7.2
  Requires PHP: 7.4
  Author: Andreas Giemza
  Author URI: http://www.andreasgiemza.de
  License: GPLv2 or later
  License URI: https://www.gnu.org/licenses/gpl-2.0.html
  Text Domain: media-consumption-log
 */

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

define('MCL_VERSION', '3.1.2');

foreach (['MclAdminHooks', 'MclCommaInTags', 'MclData', 'MclForgotten', 'MclHelpers', 'MclHooks', 'MclNumber', 'MclQuickPost', 'MclSerialsStatus', 'MclSettings', 'MclStatistics', 'MclStatus', 'MclTitle'] as $mcl_class) {
    require_once __DIR__ . "/{$mcl_class}.php";
}

register_activation_hook(__FILE__, ['MclAdminHooks', 'register_activation_hook']);
