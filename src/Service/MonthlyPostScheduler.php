<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Service;

use DateTimeImmutable;
use Manueo\Releasarium\Model\Month;
use RuntimeException;

/**
 * Publishes the post of the previous month. Runs daily: publish() skips a month that
 * already has its post, so the post appears on the 1st, or a day later if the site was down.
 */
final readonly class MonthlyPostScheduler
{
    /** Name of the cron event. */
    public const string HOOK = 'releasarium_publish_monthly_post';

    public function __construct(private MonthlyPostGenerator $generator)
    {
    }

    /**
     * Called on every request, adds the event only once. Not on activation: an update of
     * an active plugin or a must-use plugin never runs the activation hook.
     *
     * The first run is due right away, so a post that is due appears without waiting a day.
     */
    public function schedule(): void
    {
        if (wp_next_scheduled(self::HOOK) === false) {
            wp_schedule_event(time(), 'daily', self::HOOK);
        }
    }

    /**
     * Removes every event of the hook, also one a bug might have added twice.
     */
    public function unschedule(): void
    {
        wp_clear_scheduled_hook(self::HOOK);
    }

    /**
     * @param DateTimeImmutable $now In the timezone of the site, which decides where a month begins.
     *
     * @return int|null ID of the new post, or null if nothing was published.
     *
     * @throws RuntimeException If WordPress cannot save the post.
     */
    public function run(DateTimeImmutable $now): ?int
    {
        return $this->generator->publish(Month::containing($now)->previous());
    }
}
