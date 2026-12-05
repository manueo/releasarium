<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Service;

use Manueo\Releasarium\Model\Month;
use Manueo\Releasarium\Model\MonthlyPostRepository;
use Manueo\Releasarium\Model\ReleaseNote;
use Manueo\Releasarium\Model\ReleaseNoteRepository;
use Manueo\Releasarium\View\View;
use RuntimeException;

/**
 * Publishes the monthly blog post from the release notes of a month and regenerates its list.
 */
final readonly class MonthlyPostGenerator
{
    /** Class of the group block that holds the list, set in templates/monthly-post.php. */
    private const string LIST_CLASS = 'releasarium-notes';

    public function __construct(
        private ReleaseNoteRepository $notes,
        private MonthlyPostRepository $posts,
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
        if ($this->posts->idOf($month) !== null) {
            return null;
        }

        $notes = $this->notes->publishedIn($month);

        if ($notes === []) {
            return null;
        }

        return $this->posts->add(
            $month,
            title: sprintf(
                /* translators: %s: month and year, e.g. "November 2025" */
                __('Releases %s', 'releasarium'),
                wp_date('F Y', $month->start->getTimestamp(), $month->start->getTimezone()),
            ),
            content: $this->renderList($notes),
        );
    }

    /**
     * Renders the list in the month's post anew and keeps the rest of the post as it is,
     * such as an intro someone wrote above the list.
     *
     * @return int|null ID of the updated post, or null if the month has no post.
     *
     * @throws RuntimeException If WordPress cannot save the post.
     */
    public function regenerate(Month $month): ?int
    {
        $id = $this->posts->idOf($month);

        if ($id === null) {
            return null;
        }

        $list = $this->renderList($this->notes->publishedIn($month));
        $content = '';

        foreach (parse_blocks($this->posts->contentOf($id)) as $block) {
            $content .= $this->isList($block) ? $list : serialize_block($block);
        }

        $this->posts->updateContent($id, $content);

        return $id;
    }

    /**
     * Without the whitespace around it: a line break at the end of the template would be
     * kept as a block of its own on every regeneration and pile up.
     *
     * @param list<ReleaseNote> $notes
     */
    private function renderList(array $notes): string
    {
        return trim($this->view->render('monthly-post', ['notes' => $notes]));
    }

    /**
     * @param array<string, mixed> $block A block as parse_blocks() returns it.
     */
    private function isList(array $block): bool
    {
        // Someone may have added a class of their own in the editor.
        $classes = explode(' ', $block['attrs']['className'] ?? '');

        return $block['blockName'] === 'core/group' && in_array(self::LIST_CLASS, $classes, true);
    }
}
