<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Model;

use RuntimeException;

/**
 * Stores the monthly blog posts and finds them by their month. The only class that
 * knows how a post is linked to its month.
 */
final readonly class MonthlyPostRepository
{
    /** Post meta that links a monthly post to its month, as YYYY-MM. */
    private const string MONTH_META_KEY = '_releasarium_month';

    /**
     * Every status but trash counts: a monthly post set back to draft is still the month's post.
     *
     * @return int|null ID of the month's post, or null if the month has none.
     */
    public function idOf(Month $month): ?int
    {
        $ids = get_posts([
            'post_type' => 'post',
            'post_status' => 'any',
            'meta_key' => self::MONTH_META_KEY,
            'meta_value' => $month->toString(),
            'fields' => 'ids',
            'numberposts' => 1,
        ]);

        return $ids[0] ?? null;
    }

    /**
     * Publishes a new post for the month.
     *
     * @return int ID of the new post.
     *
     * @throws RuntimeException If WordPress cannot save the post.
     */
    public function add(Month $month, string $title, string $content): int
    {
        $id = wp_insert_post(wp_slash([
            'post_type' => 'post',
            'post_status' => 'publish',
            'post_title' => $title,
            'post_content' => $content,
            'meta_input' => [self::MONTH_META_KEY => $month->toString()],
        ]), true);

        if (is_wp_error($id)) {
            throw new RuntimeException('Could not create the monthly post: ' . $id->get_error_message());
        }

        return $id;
    }

    public function contentOf(int $id): string
    {
        return get_post($id)->post_content;
    }

    /**
     * @throws RuntimeException If WordPress cannot save the post.
     */
    public function updateContent(int $id, string $content): void
    {
        $result = wp_update_post(wp_slash(['ID' => $id, 'post_content' => $content]), true);

        if (is_wp_error($result)) {
            throw new RuntimeException('Could not update the monthly post: ' . $result->get_error_message());
        }
    }
}
