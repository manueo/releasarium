<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Tests\Integration;

use Manueo\Releasarium\Model\ReleaseNote;
use Manueo\Releasarium\View\View;
use WP_UnitTestCase;

final class MonthlyPostTemplateTest extends WP_UnitTestCase
{

    private View $view;

    public function set_up(): void
    {
        parent::set_up();
        $folder = dirname(__DIR__, 2) . '/templates';
        $this->view = new View($folder);
    }

    public function test_renders_the_title_of_the_note_as_a_heading(): void
    {
        $title = 'My Release Note Title';
        $releaseNote = $this->note($title);
        $output = $this->view->render('monthly-post', ['notes' => [$releaseNote]]);

        $this->assertStringContainsString('<!-- wp:heading --><h2 class="wp-block-heading">' . $title . '</h2><!-- /wp:heading -->', $output);
    }

    public function test_escapes_the_title(): void
    {
        $titleWithTags = '<b>My Release Note Title</b>';
        $releaseNote = $this->note($titleWithTags);

        $output = $this->view->render('monthly-post', ['notes' => [$releaseNote]]);

        $this->assertStringNotContainsString($titleWithTags, $output);
        $this->assertStringContainsString('&lt;b&gt;My Release Note Title&lt;/b&gt;', $output);
    }

    public function test_renders_the_content_of_the_note(): void
    {
        $content = '<!-- wp:paragraph --><p>This is the content of the release note.</p><!-- /wp:paragraph -->';
        $releaseNote = $this->note('Title', $content);

        $output = $this->view->render('monthly-post', ['notes' => [$releaseNote]]);

        $this->assertStringContainsString($content, $output);
    }

    public function test_removes_harmful_html_from_the_content(): void
    {
        $contentWithTags = '<script>alert("XSS")</script>';
        $releaseNote = $this->note('Title', $contentWithTags);

        $output = $this->view->render('monthly-post', ['notes' => [$releaseNote]]);

        $this->assertStringNotContainsString($contentWithTags, $output);
        $this->assertStringNotContainsString('script', $output);
    }

    public function test_wraps_all_notes_in_one_group_block(): void
    {
        $notes = [$this->note('mano 0.2.0'), $this->note('mano 0.3.0')];

        $output = $this->view->render('monthly-post', ['notes' => $notes]);

        $blocks = $this->blocksIn($output);
        $this->assertCount(1, $blocks);
        $this->assertSame('core/group', $blocks[0]['blockName']);
        $this->assertCount(2, $blocks[0]['innerBlocks']);
    }

    public function test_marks_and_locks_the_group_block(): void
    {
        $output = $this->view->render('monthly-post', ['notes' => [$this->note('mano 0.2.0')]]);

        // assertEquals, not assertSame: the order of the attributes doesn't matter to WordPress.
        $this->assertEquals([
            'metadata' => ['name' => 'Release notes'],
            'className' => 'releasarium-notes',
            'lock' => ['move' => true, 'remove' => true],
            'templateLock' => 'all',
        ], $this->blocksIn($output)[0]['attrs']);
        // The editor expects the class on the element too, or it reports the block as invalid.
        $this->assertStringContainsString('<div class="wp-block-group releasarium-notes">', $output);
    }

    /**
     * The top-level blocks of the markup, without the whitespace between them.
     *
     * @return list<array<string, mixed>>
     */
    private function blocksIn(string $markup): array
    {
        return array_values(array_filter(
            parse_blocks($markup),
            static fn (array $block): bool => $block['blockName'] !== null,
        ));
    }

    private function note(string $title, string $content = ''): ReleaseNote
    {
        return new ReleaseNote(
            id: 1,
            title: $title,
            content: $content
        );
    }

}