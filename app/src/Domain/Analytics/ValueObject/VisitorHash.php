<?php

declare(strict_types=1);

namespace App\Domain\Analytics\ValueObject;

final class VisitorHash
{
    private function __construct(private readonly string $value) {}

    public static function create(string $value): self
    {
        if (preg_match('/^[a-f0-9]{64}$/', $value) !== 1) {
            throw new \InvalidArgumentException('Visitor hash must be a 64-char lowercase hex string');
        }

        return new self($value);
    }

    /**
     * The day is part of the hash so the same visitor cannot be followed across days,
     * and the IP never needs to be stored.
     */
    public static function compute(string $secret, \DateTimeImmutable $day, string $ip, string $userAgent): self
    {
        return new self(hash('sha256', $secret . '|' . $day->format('Y-m-d') . '|' . $ip . '|' . $userAgent));
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
