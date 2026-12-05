<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Model;

/**
 * The text above the list in a monthly post, with the placeholders {month} and {count}.
 */
final readonly class IntroTemplate
{
    public function __construct(private string $text)
    {
    }

    /**
     * @param string $month The month as readers see it, e.g. "November 2025".
     * @param int    $count The number of release notes in the month.
     */
    public function render(string $month, int $count): string
    {
        return strtr($this->text, ['{month}' => $month, '{count}' => (string) $count]);
    }
}
