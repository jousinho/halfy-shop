<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Analytics;

use App\Domain\Analytics\ValueObject\DateRange;
use PHPUnit\Framework\TestCase;

final class DateRangeTest extends TestCase
{
    public function test_last_days__when_seven__should_include_today_and_six_previous_days(): void
    {
        $range = DateRange::lastDays(7, new \DateTimeImmutable('2026-12-18 15:30'));

        $this->assertSame('2026-12-12', $range->from()->format('Y-m-d'));
        $this->assertSame('2026-12-18', $range->to()->format('Y-m-d'));
        $this->assertCount(7, $range->days());
    }

    public function test_to_exclusive__with_any_range__should_be_midnight_after_last_day(): void
    {
        $range = DateRange::create(new \DateTimeImmutable('2026-12-01'), new \DateTimeImmutable('2026-12-18 23:59'));

        $this->assertSame('2026-12-19 00:00:00', $range->toExclusive()->format('Y-m-d H:i:s'));
    }

    public function test_is_single_day__when_from_equals_to__should_return_true(): void
    {
        $range = DateRange::create(new \DateTimeImmutable('2026-12-18 08:00'), new \DateTimeImmutable('2026-12-18 20:00'));

        $this->assertTrue($range->isSingleDay());
    }

    public function test_length_in_days__when_range_is_one_week__should_be_seven(): void
    {
        $range = DateRange::create(new \DateTimeImmutable('2026-12-12'), new \DateTimeImmutable('2026-12-18'));

        $this->assertSame(7, $range->lengthInDays());
    }

    public function test_create_date_range__when_from_is_after_to__should_throw_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        DateRange::create(new \DateTimeImmutable('2026-12-18'), new \DateTimeImmutable('2026-12-17'));
    }
}
