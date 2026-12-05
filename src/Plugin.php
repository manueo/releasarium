<?php

declare(strict_types=1);

namespace Manueo\Releasarium;

use DateTimeImmutable;
use Manueo\Releasarium\Model\IntroTemplate;
use Manueo\Releasarium\Model\MonthlyPostRepository;
use Manueo\Releasarium\Model\ReleaseNotePostType;
use Manueo\Releasarium\Model\ReleaseNoteRepository;
use Manueo\Releasarium\Service\MonthlyPostGenerator;
use Manueo\Releasarium\Service\MonthlyPostScheduler;
use Manueo\Releasarium\View\View;

/**
 * Composition root: builds the plugin's objects and hooks them into WordPress.
 */
final readonly class Plugin
{
    /**
     * @param string $file Path of the plugin's main file, which WordPress knows the plugin by.
     */
    public function __construct(private string $file)
    {
    }

    public function register(): void
    {
        // Only tells WordPress where the translations are. It loads them on first use.
        add_action('init', fn () => load_plugin_textdomain(
            'releasarium',
            false,
            dirname(plugin_basename($this->file)) . '/languages',
        ));
        add_action('init', (new ReleaseNotePostType())->register(...));
        add_action('init', fn () => $this->scheduler()->schedule());
        add_action(
            MonthlyPostScheduler::HOOK,
            fn () => $this->scheduler()->run(new DateTimeImmutable('now', wp_timezone())),
        );
        register_deactivation_hook($this->file, fn () => $this->scheduler()->unschedule());
    }

    /**
     * Built only when a hook fires: translating before init makes WordPress warn.
     */
    private function scheduler(): MonthlyPostScheduler
    {
        return new MonthlyPostScheduler(new MonthlyPostGenerator(
            new ReleaseNoteRepository(),
            new MonthlyPostRepository(),
            new View(dirname($this->file) . '/templates'),
            /* translators: Keep the placeholders: {month} becomes month and year, {count} the number of release notes. */
            new IntroTemplate(__('Here is everything that changed in {month}.', 'releasarium')),
        ));
    }
}
