<?php
/**
 * Plugin Name:  Releasarium
 * Description:  Publishes release notes from your projects via API as monthly blog posts.
 * Version:      0.2.0
 * Requires at least: 7.1
 * Requires PHP: 8.3
 * Author:       manueo
 * License:      MIT
 * Text Domain:  releasarium
 * Domain Path:  /languages
 */

declare(strict_types=1);

namespace Manueo\Releasarium;

defined('ABSPATH') || exit;

// Loads the plugin's classes from src/, following PSR-4. In a Composer project like
// Bedrock, Composer's autoloader finds them first. Everywhere else, such as an install
// from the release ZIP, this one does: the plugin has no dependencies, so the ZIP
// needs no vendor/ folder.
spl_autoload_register(static function (string $class): void {
    $prefix = __NAMESPACE__ . '\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

(new Plugin(__FILE__))->register();