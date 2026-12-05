<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Service;

use Manueo\Releasarium\Model\Month;
use Manueo\Releasarium\Model\ReleaseNoteRepository;
use Manueo\Releasarium\View\View;
use RuntimeException;

/**
 * Publishes the monthly blog post from the release notes of a month.
 */
final readonly class MonthlyPostGenerator
{
    /** Post meta that links a monthly post to its month, as YYYY-MM. */
    public const string MONTH_META_KEY = '_releasarium_month';

    public function __construct(
        private ReleaseNoteRepository $notes,
        private View $view,
    ) {
    }

    /**
     * Skips a month that already has its post, unless that post is in the trash.
     *
     * @return int|null ID of the new post, or null if nothing was published: the month
     *                  already has its post, or it has no published notes.
     *
     * @throws RuntimeException If WordPress cannot save the post.
     */
    public function publish(Month $month): ?int
    {
        if ($this->hasPost($month)) {
            return null;
        }

        $notes = $this->notes->publishedIn($month);

        if ($notes === []) {
            return null;
        }

        $id = wp_insert_post(wp_slash([
            'post_type' => 'post',
            'post_status' => 'publish',
            'post_title' => sprintf(
                /* translators: %s: month and year, e.g. "November 2025" */
                __('Releases %s', 'releasarium'),
                wp_date('F Y', $month->start->getTimestamp(), $month->start->getTimezone()),
            ),
            'post_content' => $this->view->render('monthly-post', ['notes' => $notes]),
            'meta_input' => [self::MONTH_META_KEY => $month->toString()],
        ]), true);

        if (is_wp_error($id)) {
            throw new RuntimeException('Could not create the monthly post: ' . $id->get_error_message());
        }

        return $id;
    }

    private function hasPost(Month $month): bool
    {
        return get_posts([
            'post_type' => 'post',
            // Every status but trash: a monthly post set back to draft still counts.
            'post_status' => 'any',
            'meta_key' => self::MONTH_META_KEY,
            'meta_value' => $month->toString(),
            'fields' => 'ids',
            'numberposts' => 1,
        ]) !== [];
    }
}
