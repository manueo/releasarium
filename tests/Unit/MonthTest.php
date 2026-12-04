<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Tests\Unit;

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