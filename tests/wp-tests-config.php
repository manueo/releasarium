<?php
/**
 * Configuration for the WordPress test suite.
 *
 * Never point this at a real database: the test suite empties its tables.
 * Every value can be overridden with an environment variable, e.g. in CI.
 */

// WordPress core of the Bedrock project this plugin is installed in.
define('ABSPATH', getenv('WP_CORE_DIR') ?: '/var/www/html/web/wp/');

// Bedrock's core has no wp-content folder, so the tests get their own.
define('WP_CONTENT_DIR', sys_get_temp_dir() . '/releasarium-tests');
if (!is_dir(WP_CONTENT_DIR . '/uploads')) {
    mkdir(WP_CONTENT_DIR . '/uploads', 0777, true);
}

// The plugin folder is the one this plugin lies in, as in a real install, so that
// plugin_basename() and load_plugin_textdomain() find it.
define('WP_PLUGIN_DIR', dirname(__DIR__, 2));

define('DB_NAME', getenv('WP_TESTS_DB_NAME') ?: 'wordpress_test');
define('DB_USER', getenv('WP_TESTS_DB_USER') ?: 'wordpress_test');
define('DB_PASSWORD', getenv('WP_TESTS_DB_PASSWORD') ?: 'wordpress_test');
define('DB_HOST', getenv('WP_TESTS_DB_HOST') ?: 'db');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');

$table_prefix = 'wptests_';

define('WP_TESTS_DOMAIN', 'example.org');
define('WP_TESTS_EMAIL', 'admin@example.org');
define('WP_TESTS_TITLE', 'Test Blog');
define('WP_PHP_BINARY', 'php');