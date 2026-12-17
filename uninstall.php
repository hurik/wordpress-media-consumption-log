<?php

/*
  Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
  GPLv2 or later, see license.txt
 */

// Only the saved data is removed, it can be built again from the posts. The settings and the status of the serials
// stay, so an accidentally deleted plugin can be installed again without losing anything.
defined('WP_UNINSTALL_PLUGIN') || exit;

delete_option('mcl_data');
