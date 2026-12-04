<?php
/**
 * Plugin Name: Releasarium
 * Description: Release notes via API als monatliche Blogposts.
 * Version:     0.1.0
 * Requires PHP: 8.3
 * Author:      manueo
 * License:     MIT
 * Text Domain: releasarium
 */
defined('ABSPATH') || exit;

add_action('init', function (): void {
    register_post_type('releasarium_note', [
        'labels' => [
            'name'          => __('Release Notes', 'releasarium'),
            'singular_name' => __('Release Note', 'releasarium'),
        ],
        'public'       => false,
        'show_ui'      => true,
        'show_in_rest' => true,
        'menu_icon'    => 'dashicons-megaphone',
        'supports'     => ['title', 'editor'],
    ]);
});