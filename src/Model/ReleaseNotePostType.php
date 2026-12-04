<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Model;

/**
 * Stores release notes as a custom post type.
 */
final class ReleaseNotePostType
{
    public const string NAME = 'releasarium_note';

    public function register(): void
    {
        register_post_type(self::NAME, [
            'labels'       => [
                'name'          => __('Release Notes', 'releasarium'),
                'singular_name' => __('Release Note', 'releasarium'),
            ],
            'public'       => false,
            'show_ui'      => true,
            'show_in_rest' => true,
            'menu_icon'    => 'dashicons-megaphone',
            'supports'     => ['title', 'editor'],
        ]);
    }
}