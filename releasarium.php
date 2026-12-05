<?php
/**
 * Plugin Name:  Releasarium
 * Description:  Publishes release notes from your projects via API as monthly blog posts.
 * Version:      0.1.0
 * Requires PHP: 8.3
 * Author:       manueo
 * License:      MIT
 * Text Domain:  releasarium
 */

declare(strict_types=1);

namespace Manueo\Releasarium;

defined('ABSPATH') || exit;

// In a Composer project like Bedrock, the root autoloader already knows this
// plugin. Standalone installs bring their own vendor/ folder.
if (!class_exists(Plugin::class) && is_readable(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
}

(new Plugin(__FILE__))->register();