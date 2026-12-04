<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Model;

use WP_Post;

/**
 * Loads release notes. The only class that knows they are stored as posts.
 */
final readonly class ReleaseNoteRepository
{
    /**
     * @return list<ReleaseNote>
     */
    public function publishedIn(Month $month): array
    {
        $posts = get_posts([
            'post_type' => ReleaseNotePostType::NAME,
            'date_query' => [
                [
                    'month' => $month->monthNumber(),
                    'year' => $month->year(),
                ],
            ],
            'orderby' => 'date',
            'order' => 'ASC',
            'post_status' => 'publish',
            // No limit: a month has at most a few dozen notes, and a silently missing note in the monthly post would go unnoticed.
            'numberposts' => -1,
        ]);

        return array_map($this->toReleaseNote(...), $posts);
    }

    private function toReleaseNote(WP_Post $post): ReleaseNote
    {
        return new ReleaseNote($post->ID, $post->post_title, $post->post_content);
    }
}