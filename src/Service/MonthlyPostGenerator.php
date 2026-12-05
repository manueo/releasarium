<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Service;

use Manueo\Releasarium\Model\IntroTemplate;
use Manueo\Releasarium\Model\Month;
use Manueo\Releasarium\Model\MonthlyPostRepository;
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
        private IntroTemplate $intro,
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

        $monthName = wp_date('F Y', $month->start->getTimestamp(), $month->start->getTimezone());
        $intro = $this->render('monthly-post-intro', [
            'intro' => $this->intro->render($monthName, count($notes)),
        ]);

        return $this->posts->add(
            $month,
            /* translators: %s: month and year, e.g. "November 2025" */
            title: sprintf(__('Releases %s', 'releasarium'), $monthName),
            // An empty line between blocks, as the block editor writes them.
            content: $intro . "\n\n" . $this->render('monthly-post', ['notes' => $notes]),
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

        $list = $this->render('monthly-post', ['notes' => $this->notes->publishedIn($month)]);
        $content = '';

        foreach (parse_blocks($this->posts->contentOf($id)) as $block) {
            $content .= $this->isList($block) ? $list : serialize_block($block);
        }

        $this->posts->updateContent($id, $content);

        return $id;
    }

    /**
     * Renders a template without the whitespace around it: a line break at the end of the
     * template would be kept as a block of its own on every regeneration and pile up.
     *
     * @param array<string, mixed> $data
     */
    private function render(string $template, array $data): string
    {
        return trim($this->view->render($template, $data));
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
