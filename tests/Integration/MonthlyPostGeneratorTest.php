<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Tests\Integration;

use Manueo\Releasarium\Model\IntroTemplate;
use Manueo\Releasarium\Model\Month;
use Manueo\Releasarium\Model\MonthlyPostRepository;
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
            new MonthlyPostRepository(),
            new View(dirname(__DIR__, 2) . '/templates'),
            new IntroTemplate('Here is what changed in {month}: {count} releases.'),
        );
        $this->november = Month::fromString('2025-11', wp_timezone());
    }

    public function test_returns_null_when_the_month_has_no_notes(): void
    {
        $id = $this->generator->publish($this->november);

        $this->assertNull($id);
    }

    public function test_publishes_a_post_named_after_the_month(): void
    {
        $this->createNote('2025-11-05 10:00:00');

        $id = $this->generator->publish($this->november);

        $post = get_post($id);
        $this->assertSame('post', $post->post_type);
        $this->assertSame('publish', $post->post_status);
        $this->assertSame('Releases November 2025', $post->post_title);
    }

    public function test_remembers_the_month_on_the_post(): void
    {
        $this->createNote('2025-11-05 10:00:00');

        $id = $this->generator->publish($this->november);

        $this->assertSame('2025-11', get_post_meta($id, '_releasarium_month', true));
    }

    public function test_skips_a_month_that_already_has_its_post(): void
    {
        $this->createNote('2025-11-05 10:00:00');
        $this->generator->publish($this->november);

        $id = $this->generator->publish($this->november);

        $this->assertNull($id);
        $this->assertCount(1, get_posts([
            'post_type' => 'post',
            'post_status' => 'any',
            'meta_key' => '_releasarium_month',
            'meta_value' => '2025-11',
        ]));
    }

    public function test_puts_the_intro_above_the_list(): void
    {
        $this->createNote('2025-11-05 10:00:00', 'mano 0.2.0');
        $this->createNote('2025-11-20 10:00:00', 'mano 0.3.0');

        $id = $this->generator->publish($this->november);

        $this->assertStringStartsWith(
            '<!-- wp:paragraph --><p>Here is what changed in November 2025: 2 releases.</p><!-- /wp:paragraph -->',
            get_post($id)->post_content,
        );
    }

    public function test_regenerating_replaces_the_list_but_keeps_the_rest_of_the_post(): void
    {
        $this->createNote('2025-11-05 10:00:00', 'mano 0.2.0');
        $id = $this->generator->publish($this->november);
        // Someone writes an intro above the list.
        $intro = '<!-- wp:paragraph --><p>Written by a human.</p><!-- /wp:paragraph -->';
        wp_update_post(wp_slash(['ID' => $id, 'post_content' => $intro . get_post($id)->post_content]));
        $this->createNote('2025-11-20 10:00:00', 'mano 0.3.0');

        $this->generator->regenerate($this->november);

        $content = get_post($id)->post_content;
        $this->assertStringStartsWith($intro, $content);
        $this->assertStringContainsString('mano 0.3.0', $content);
        $this->assertSame(1, substr_count($content, '<!-- wp:group'));
    }

    public function test_regenerating_returns_null_when_the_month_has_no_post(): void
    {
        // The month has notes, but its post was never published.
        $this->createNote('2025-11-05 10:00:00');

        $id = $this->generator->regenerate($this->november);

        $this->assertNull($id);
    }

    public function test_regenerating_without_new_notes_leaves_the_post_unchanged(): void
    {
        $this->createNote('2025-11-05 10:00:00');
        $id = $this->generator->publish($this->november);
        $published = get_post($id)->post_content;

        $this->generator->regenerate($this->november);

        $this->assertSame($published, get_post($id)->post_content);
    }

    public function test_regenerating_throws_when_wordpress_cannot_save_the_post(): void
    {
        $this->createNote('2025-11-05 10:00:00');
        $this->generator->publish($this->november);
        // Added after publishing, or the post itself could not be saved either.
        add_filter('wp_insert_post_empty_content', '__return_true');

        $this->expectException(RuntimeException::class);

        $this->generator->regenerate($this->november);
    }

    public function test_puts_the_notes_of_the_month_into_the_post(): void
    {
        $this->createNote('2025-11-05 10:00:00', 'mano 0.2.0', '<!-- wp:paragraph --><p>Adds the api command.</p><!-- /wp:paragraph -->');
        $this->createNote('2025-11-20 10:00:00', 'mano 0.3.0', '<!-- wp:paragraph --><p>Adds the test command.</p><!-- /wp:paragraph -->');

        $id = $this->generator->publish($this->november);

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

        $this->generator->publish($this->november);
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
