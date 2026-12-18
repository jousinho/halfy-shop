<?php

declare(strict_types=1);

namespace App\Domain\Analytics\ValueObject;

final class TrafficOrigin
{
    private function __construct(
        private readonly TrafficSource $source,
        private readonly ?string $referrerHost,
    ) {}

    public static function create(TrafficSource $source, ?string $referrerHost): self
    {
        $host = $referrerHost !== null ? mb_strtolower(trim($referrerHost)) : null;

        return new self($source, $host === '' ? null : $host);
    }

    public function source(): TrafficSource
    {
        return $this->source;
    }

    public function referrerHost(): ?string
    {
        return $this->referrerHost;
    }
}
