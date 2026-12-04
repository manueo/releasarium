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
    public function test_finds_a_published_note_of_the_month(): void
    {
        $id = self::createFactoryPost('2025-11-05 10:00:00');
        $notes = (new ReleaseNoteRepository())->publishedIn(Month::fromString('2025-11', wp_timezone()));

        $this->assertEquals([new ReleaseNote($id, 'mano 0.2.0', 'Adds the api command.')], $notes);
    }

    /**
     * @dataProvider datesOutsideNovember
     */
    public function test_ignores_notes_of_another_month($date): void
    {
        self::createFactoryPost($date);

        $notes = (new ReleaseNoteRepository())->publishedIn(Month::fromString('2025-11', wp_timezone()));
        $this->assertEquals([], $notes);
    }

    /**
     * @dataProvider datesInsideNovember
     */
    public function test_dates_inside_november($date): void
    {
        self::createFactoryPost($date);

        $notes = (new ReleaseNoteRepository())->publishedIn(Month::fromString('2025-11', wp_timezone()));
        $this->assertEquals(1, count($notes));
    }

    public function createFactoryPost(string $date): int
    {
        return self::factory()->post->create([
            'post_type' => ReleaseNotePostType::NAME,
            'post_status' => 'publish',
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
}