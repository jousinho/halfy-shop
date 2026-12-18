<?php

declare(strict_types=1);

namespace App\Domain\Analytics\ValueObject;

final class DateRange
{
    private function __construct(
        private readonly \DateTimeImmutable $from,
        private readonly \DateTimeImmutable $to,
    ) {}

    public static function create(\DateTimeImmutable $from, \DateTimeImmutable $to): self
    {
        $from = $from->setTime(0, 0);
        $to   = $to->setTime(0, 0);

        if ($from > $to) {
            throw new \InvalidArgumentException('Range start cannot be after range end');
        }

        return new self($from, $to);
    }

    public static function lastDays(int $days, \DateTimeImmutable $today): self
    {
        if ($days < 1) {
            throw new \InvalidArgumentException('Days must be at least 1');
        }

        return self::create($today->modify(sprintf('-%d days', $days - 1)), $today);
    }

    public function from(): \DateTimeImmutable
    {
        return $this->from;
    }

    public function to(): \DateTimeImmutable
    {
        return $this->to;
    }

    public function toExclusive(): \DateTimeImmutable
    {
        return $this->to->modify('+1 day');
    }

    public function lengthInDays(): int
    {
        return $this->from->diff($this->to)->days + 1;
    }

    public function isSingleDay(): bool
    {
        return $this->from == $this->to;
    }

    /** @return list<\DateTimeImmutable> */
    public function days(): array
    {
        $days = [];
        for ($day = $this->from; $day <= $this->to; $day = $day->modify('+1 day')) {
            $days[] = $day;
        }

        return $days;
    }
}
