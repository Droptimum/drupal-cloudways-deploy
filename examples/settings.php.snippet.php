<?php

/**
 * @file
 * Add to the END of web/sites/default/settings.php (committed to Git).
 *
 * Shared settings live here; secrets live in settings.cloudways.php,
 * which exists only on the server.
 */

$settings['config_sync_directory'] = '../config/sync';

if (file_exists($app_root . '/' . $site_path . '/settings.cloudways.php')) {
  include $app_root . '/' . $site_path . '/settings.cloudways.php';
}
