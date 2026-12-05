<?php

declare(strict_types=1);

namespace Manueo\Releasarium\View;

use InvalidArgumentException;

/**
 * Renders a PHP template with data and returns the output as a string.
 */
final readonly class View
{
    public function __construct(private string $directory)
    {
    }

    /**
     * @param string $template Name of a template in the directory, without ".php".
     * @param array<string, mixed> $data Variables for the template, keyed by name.
     *
     * @throws InvalidArgumentException If the template does not exist.
     * @throws \Throwable Whatever the template throws.
     */
    public function render(string $template, array $data = []): string
    {
        $file = $this->directory . '/' . $template . '.php';

        if (!is_file($file)) {
            throw new InvalidArgumentException(sprintf('Template "%s" not found in %s.', $template, $this->directory));
        }

        extract($data, EXTR_SKIP);
        ob_start();

        try {
            require $file;

            // ob_get_contents() returns false only without an active buffer, and one was just started.
            return (string) ob_get_contents();
        } finally {
            // Runs on return and on exception, so the buffer never stays open.
            ob_end_clean();
        }
    }
}
