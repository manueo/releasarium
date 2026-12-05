<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Manueo\Releasarium\Model\Month;
use PHPUnit\Framework\TestCase;

final class MonthTest extends TestCase
{
    public function test_starts_at_midnight_on_the_first_in_the_given_timezone(): void
    {
        $month = Month::fromString('2025-11', new DateTimeZone('Europe/Vienna'));

        $this->assertSame('2025-11-01 00:00:00', $month->start->format('Y-m-d H:i:s'));
        $this->assertSame('Europe/Vienna', $month->start->getTimezone()->getName());
    }

    public function test_returns_the_month_number(): void
    {
        $month = Month::fromString('2025-11', new DateTimeZone('UTC'));

        $this->assertSame(11, $month->monthNumber());
    }

    public function test_returns_the_year(): void
    {
        $month = Month::fromString('2025-11', new DateTimeZone('UTC'));

        $this->assertSame(2025, $month->year());
    }

    public function test_turns_back_into_the_string_it_was_created_from(): void
    {
        $month = Month::fromString('2025-03', new DateTimeZone('UTC'));

        $this->assertSame('2025-03', $month->toString());
    }

    public function test_finds_the_month_a_date_lies_in(): void
    {
        $date = new DateTimeImmutable('2025-11-20 14:30:00', new DateTimeZone('Europe/Vienna'));

        $month = Month::containing($date);

        $this->assertSame('2025-11-01 00:00:00 Europe/Vienna', $month->start->format('Y-m-d H:i:s e'));
    }

    public function test_returns_the_previous_month_across_the_turn_of_the_year(): void
    {
        $month = Month::fromString('2026-01', new DateTimeZone('Europe/Vienna'));

        $previous = $month->previous();

        $this->assertSame('2025-12-01 00:00:00 Europe/Vienna', $previous->start->format('Y-m-d H:i:s e'));
    }

    /**
     * @dataProvider invalidMonths
     */
    public function test_rejects_an_invalid_month(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        Month::fromString($value, new DateTimeZone('UTC'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidMonths(): array
    {
        return [
            'month 13' => ['2025-13'],
            'single-digit month' => ['2025-1'],
            'with a day' => ['2025-11-05'],
            'month name' => ['november'],
            'empty string' => [''],
        ];
    }
}