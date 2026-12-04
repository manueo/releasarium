<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Model;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * A calendar month in a given timezone, e.g. November 2025 in Europe/Vienna.
 */
final readonly class Month
{
    private function __construct(public DateTimeImmutable $start)
    {
    }

    /**
     * @throws InvalidArgumentException If $value is not a month in the format YYYY-MM.
     */
    public static function fromString(string $value, DateTimeZone $timezone): self
    {
        $start = DateTimeImmutable::createFromFormat('!Y-m', $value, $timezone);

        if ($start === false || $start->format('Y-m') !== $value) {
            throw new InvalidArgumentException(sprintf('"%s" is not a month in the format YYYY-MM.', $value));
        }

        return new self($start);
    }

    public function monthNumber(): int
    {
        return (int) $this->start->format('m');
    }
    public function year(): int
    {
        return (int) $this->start->format('Y');
    }
}