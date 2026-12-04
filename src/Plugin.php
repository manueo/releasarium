<?php

declare(strict_types=1);

namespace Manueo\Releasarium;

use Manueo\Releasarium\Model\ReleaseNotePostType;

/**
 * Composition root: builds the plugin's objects and hooks them into WordPress.
 */
final readonly class Plugin
{
    public function register(): void
    {
        add_action('init', (new ReleaseNotePostType())->register(...));
    }
}