<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Tests\Integration;

use DateTimeImmutable;
use Manueo\Releasarium\Model\ReleaseNotePostType;
use WP_UnitTestCase;

final class PluginTest extends WP_UnitTestCase
{
    public function tear_down(): void
    {
        // A test may load the German translation, the other tests expect the English texts.
        unload_textdomain('releasarium', true);

        parent::tear_down();
    }

    /**
     * @dataProvider germanLocales
     */
    public function test_speaks_german_on_a_german_site(string $locale): void
    {
        add_filter('pre_determine_locale', static fn (): string => $locale);

        do_action('init');

        $this->assertSame('Neu im %s', __('Releases %s', 'releasarium'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function germanLocales(): array
    {
        return [
            'Germany' => ['de_DE'],
            'Austria' => ['de_AT'],
        ];
    }

    public function test_schedules_the_monthly_post_on_every_request(): void
    {
        wp_clear_scheduled_hook('releasarium_publish_monthly_post');

        do_action('init');

        $this->assertNotFalse(wp_next_scheduled('releasarium_publish_monthly_post'));
    }

    public function test_the_cron_event_publishes_the_post_of_the_previous_month(): void
    {
        // Relative to the real date: the plugin hands the current time to the scheduler.
        $lastMonth = new DateTimeImmutable('first day of last month', wp_timezone());
        self::factory()->post->create([
            'post_type' => ReleaseNotePostType::NAME,
            'post_title' => 'mano 0.2.0',
            'post_date' => $lastMonth->format('Y-m-d 10:00:00'),
        ]);

        do_action('releasarium_publish_monthly_post');

        $this->assertCount(1, get_posts([
            'post_type' => 'post',
            'meta_key' => '_releasarium_month',
            'meta_value' => $lastMonth->format('Y-m'),
        ]));
    }

    public function test_deactivating_removes_the_cron_event(): void
    {
        wp_schedule_event(time(), 'daily', 'releasarium_publish_monthly_post');

        // What deactivate_plugins() fires for this plugin.
        do_action('deactivate_' . plugin_basename(dirname(__DIR__, 2) . '/releasarium.php'));

        $this->assertFalse(wp_next_scheduled('releasarium_publish_monthly_post'));
    }
}
