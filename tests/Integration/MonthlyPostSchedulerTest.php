<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Tests\Integration;

use DateTimeImmutable;
use Manueo\Releasarium\Model\IntroTemplate;
use Manueo\Releasarium\Model\MonthlyPostRepository;
use Manueo\Releasarium\Model\ReleaseNotePostType;
use Manueo\Releasarium\Model\ReleaseNoteRepository;
use Manueo\Releasarium\Service\MonthlyPostGenerator;
use Manueo\Releasarium\Service\MonthlyPostScheduler;
use Manueo\Releasarium\View\View;
use WP_UnitTestCase;

final class MonthlyPostSchedulerTest extends WP_UnitTestCase
{
    private MonthlyPostScheduler $scheduler;

    public function set_up(): void
    {
        parent::set_up();

        // The plugin scheduled the event already, when the test suite booted WordPress.
        wp_clear_scheduled_hook('releasarium_publish_monthly_post');

        $this->scheduler = new MonthlyPostScheduler(new MonthlyPostGenerator(
            new ReleaseNoteRepository(),
            new MonthlyPostRepository(),
            new View(dirname(__DIR__, 2) . '/templates'),
            new IntroTemplate('Here is what changed in {month}.'),
        ));
    }

    public function test_publishes_the_post_of_the_previous_month(): void
    {
        self::factory()->post->create([
            'post_type' => ReleaseNotePostType::NAME,
            'post_title' => 'mano 0.2.0',
            'post_date' => '2025-11-20 10:00:00',
        ]);

        $id = $this->scheduler->run(new DateTimeImmutable('2025-12-01 03:00:00', wp_timezone()));

        $this->assertSame('Releases November 2025', get_post($id)->post_title);
    }

    public function test_schedules_itself_to_run_daily(): void
    {
        $this->scheduler->schedule();

        $this->assertSame('daily', wp_get_schedule('releasarium_publish_monthly_post'));
    }

    public function test_does_not_schedule_itself_twice(): void
    {
        // Scheduled on an earlier request.
        wp_schedule_event(time() - DAY_IN_SECONDS, 'daily', 'releasarium_publish_monthly_post');

        $this->scheduler->schedule();

        $this->assertSame(1, $this->countEvents('releasarium_publish_monthly_post'));
    }

    public function test_unschedules_itself(): void
    {
        $this->scheduler->schedule();

        $this->scheduler->unschedule();

        $this->assertFalse(wp_next_scheduled('releasarium_publish_monthly_post'));
    }

    private function countEvents(string $hook): int
    {
        $count = 0;

        // Grouped by time first, then by hook.
        foreach (_get_cron_array() as $hooks) {
            $count += count($hooks[$hook] ?? []);
        }

        return $count;
    }
}
