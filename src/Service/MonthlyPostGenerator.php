<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Service;

use Manueo\Releasarium\Model\Month;
use Manueo\Releasarium\Model\ReleaseNoteRepository;
use Manueo\Releasarium\View\View;
use RuntimeException;

/**
 * Creates the draft of the monthly blog post from the release notes of a month.
 */
final readonly class MonthlyPostGenerator
{
    public function __construct(
        private ReleaseNoteRepository $notes,
        private View $view,
    ) {
    }

    /**
     * @return int|null ID of the new draft, or null if the month has no published notes.
     *
     * @throws RuntimeException If WordPress cannot save the post.
     */
    public function createDraft(Month $month): ?int
    {
        $notes = $this->notes->publishedIn($month);

        if ($notes === []) {
            return null;
        }

        $id = wp_insert_post(wp_slash([
            'post_type' => 'post',
            'post_status' => 'draft',
            'post_title' => sprintf(
                /* translators: %s: month and year, e.g. "November 2025" */
                __('Releases %s', 'releasarium'),
                wp_date('F Y', $month->start->getTimestamp(), $month->start->getTimezone()),
            ),
            'post_content' => $this->view->render('monthly-post', ['notes' => $notes]),
        ]), true);

        if (is_wp_error($id)) {
            throw new RuntimeException('Could not create the monthly post: ' . $id->get_error_message());
        }

        return $id;
    }
}
