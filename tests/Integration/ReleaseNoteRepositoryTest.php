<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Tests\Integration;

use Manueo\Releasarium\Model\Month;
use Manueo\Releasarium\Model\ReleaseNote;
use Manueo\Releasarium\Model\ReleaseNotePostType;
use Manueo\Releasarium\Model\ReleaseNoteRepository;
use WP_UnitTestCase;

final class ReleaseNoteRepositoryTest extends WP_UnitTestCase
{
    private ReleaseNoteRepository $notes;
    private Month $november;

    public function set_up(): void
    {
        parent::set_up();

        $this->notes = new ReleaseNoteRepository();
        $this->november = Month::fromString('2025-11', wp_timezone());
    }

    public function test_finds_a_published_note_of_the_month(): void
    {
        $id = $this->createPost('2025-11-05 10:00:00');
        $notes = $this->notes->publishedIn($this->november);

        $this->assertEquals([new ReleaseNote($id, 'mano 0.2.0', 'Adds the api command.')], $notes);
    }

    /**
     * @dataProvider datesOutsideNovember
     */
    public function test_ignores_notes_of_another_month(string $date): void
    {
        $this->createPost($date);
        $notes = $this->notes->publishedIn($this->november);

        $this->assertSame([], $notes);
    }

    /**
     * @dataProvider datesInsideNovember
     */
    public function test_finds_notes_on_the_edges_of_the_month(string $date): void
    {
        $id = $this->createPost($date);
        $notes = $this->notes->publishedIn($this->november);

        $this->assertSame([$id], array_column($notes, 'id'));
    }

    public function test_return_oldest_note_first(): void
    {
        $secondNote = $this->createPost('2025-11-05 10:00:00');
        $firstNote = $this->createPost('2025-11-01 00:00:00');
        $lastNote = $this->createPost('2025-11-30 23:59:59');

        $notes = $this->notes->publishedIn($this->november);

        $this->assertSame([$firstNote, $secondNote, $lastNote], array_column($notes, 'id'));
    }

    public function test_return_all_notes(): void
    {
        $count = 10;
        for ($i = 0; $i < $count; $i++) {
            $this->createPost('2025-11-01 00:01:00');
        }

        $notes = $this->notes->publishedIn($this->november);
        $this->assertCount($count, $notes);
    }

    /**
     * @dataProvider notesThatAreNotPublished
     */
    public function test_ignores_notes_that_are_not_published($status): void
    {
        $id = $this->createPost('2025-11-05 10:00:00');

        $this->createPost('2025-11-05 10:00:00', $status);

        $notes = $this->notes->publishedIn($this->november);

        $this->assertSame([$id], array_column($notes, 'id'));
    }

    private function createPost(string $date, string $post_status = 'publish'): int
    {
        return self::factory()->post->create([
            'post_type' => ReleaseNotePostType::NAME,
            'post_status' => $post_status,
            'post_title' => 'mano 0.2.0',
            'post_content' => 'Adds the api command.',
            'post_date' => $date,
        ]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function datesOutsideNovember(): array
    {
        return [
            'wrong month october' => ['2025-10-31 23:59:59'],
            'wrong month december' => ['2025-12-01 00:00:00'],
            'wrong year but real month' => ['2026-11-05 10:00:00'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function datesInsideNovember(): array
    {
        return [
            'month november start' => ['2025-11-01 00:00:00'],
            'month november end' => ['2025-11-30 23:59:59'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notesThatAreNotPublished(): array
    {
        return [
            'pending note' => ['pending'],
            'draft note' => ['draft'],
            'private note' => ['private'],
            'deleted note' => ['trash'],
        ];
    }
}