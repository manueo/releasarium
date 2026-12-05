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
    private const string FORMAT = 'Y-m';

    private function __construct(public DateTimeImmutable $start)
    {
    }

    /**
     * @throws InvalidArgumentException If $value is not a month in the format YYYY-MM.
     */
    public static function fromString(string $value, DateTimeZone $timezone): self
    {
        $start = DateTimeImmutable::createFromFormat('!' . self::FORMAT, $value, $timezone);

        if ($start === false || $start->format(self::FORMAT) !== $value) {
            throw new InvalidArgumentException(sprintf('"%s" is not a month in the format YYYY-MM.', $value));
        }

        return new self($start);
    }

    /**
     * The month the date lies in, in the date's timezone.
     */
    public static function containing(DateTimeImmutable $date): self
    {
        return self::fromString($date->format(self::FORMAT), $date->getTimezone());
    }

    public function previous(): self
    {
        // Safe because the start is always the 1st: from March 31st, "-1 month" would land on March 3rd.
        return new self($this->start->modify('-1 month'));
    }

    public function monthNumber(): int
    {
        return (int) $this->start->format('m');
    }

    /**
     * The month in the format YYYY-MM, the counterpart to fromString().
     */
    public function toString(): string
    {
        return $this->start->format(self::FORMAT);
    }

    public function year(): int
    {
        return (int) $this->start->format('Y');
    }
}