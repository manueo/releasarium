<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Tests\Integration;

use Manueo\Releasarium\Model\Month;
use Manueo\Releasarium\Model\ReleaseNotePostType;
use Manueo\Releasarium\Model\ReleaseNoteRepository;
use Manueo\Releasarium\Service\MonthlyPostGenerator;
use Manueo\Releasarium\View\View;
use RuntimeException;
use WP_UnitTestCase;

final class MonthlyPostGeneratorTest extends WP_UnitTestCase
{
    private MonthlyPostGenerator $generator;
    private Month $november;

    public function set_up(): void
    {
        parent::set_up();

        $this->generator = new MonthlyPostGenerator(
            new ReleaseNoteRepository(),
            new View(dirname(__DIR__, 2) . '/templates'),
        );
        $this->november = Month::fromString('2025-11', wp_timezone());
    }

    public function test_returns_null_when_the_month_has_no_notes(): void
    {
        $id = $this->generator->createDraft($this->november);

        $this->assertNull($id);
    }

    public function test_creates_a_draft_post_named_after_the_month(): void
    {
        $this->createNote('2025-11-05 10:00:00');

        $id = $this->generator->createDraft($this->november);

        $post = get_post($id);
        $this->assertSame('post', $post->post_type);
        $this->assertSame('draft', $post->post_status);
        $this->assertSame('Releases November 2025', $post->post_title);
    }

    public function test_puts_the_notes_of_the_month_into_the_post(): void
    {
        $this->createNote('2025-11-05 10:00:00', 'mano 0.2.0', '<!-- wp:paragraph --><p>Adds the api command.</p><!-- /wp:paragraph -->');
        $this->createNote('2025-11-20 10:00:00', 'mano 0.3.0', '<!-- wp:paragraph --><p>Adds the test command.</p><!-- /wp:paragraph -->');

        $id = $this->generator->createDraft($this->november);

        $content = get_post($id)->post_content;
        $this->assertStringContainsString('<h2 class="wp-block-heading">mano 0.2.0</h2>', $content);
        $this->assertStringContainsString('<p>Adds the api command.</p>', $content);
        $this->assertStringContainsString('<h2 class="wp-block-heading">mano 0.3.0</h2>', $content);
        $this->assertStringContainsString('<p>Adds the test command.</p>', $content);
    }

    public function test_throws_when_wordpress_cannot_save_the_post(): void
    {
        $this->createNote('2025-11-05 10:00:00');
        // Added after the note, or the note itself could not be saved either.
        add_filter('wp_insert_post_empty_content', '__return_true');

        $this->expectException(RuntimeException::class);

        $this->generator->createDraft($this->november);
    }

    private function createNote(string $date, string $title = 'mano 0.2.0', string $content = ''): int
    {
        return self::factory()->post->create([
            'post_type' => ReleaseNotePostType::NAME,
            'post_title' => $title,
            'post_content' => $content,
            'post_date' => $date,
        ]);
    }
}
