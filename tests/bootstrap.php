<?php
declare(strict_types=1);

/**
 * Boots WordPress with the test database and loads the plugin.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

// Tell the WordPress test suite where its configuration is.
putenv('WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php');

require getenv('WP_PHPUNIT__DIR') . '/includes/functions.php';

// Load the plugin before WordPress runs its hooks.
tests_add_filter('muplugins_loaded', static function (): void {
    require dirname(__DIR__) . '/releasarium.php';
});

require getenv('WP_PHPUNIT__DIR') . '/includes/bootstrap.php';