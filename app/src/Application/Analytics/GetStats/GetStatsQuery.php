<?php

declare(strict_types=1);

namespace App\Application\Analytics\GetStats;

use App\Domain\Analytics\ValueObject\DateRange;

final class GetStatsQuery
{
    private function __construct(public readonly DateRange $range) {}

    public static function create(DateRange $range): self
    {
        return new self($range);
    }
}
