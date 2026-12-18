<?php

declare(strict_types=1);

namespace App\Application\Analytics\RecordPageView;

final class RecordPageViewCommand
{
    private function __construct(
        public readonly string $path,
        public readonly string $ip,
        public readonly ?string $userAgent,
        public readonly ?string $referer,
        public readonly string $ownHost,
        public readonly \DateTimeImmutable $occurredOn,
    ) {}

    public static function create(
        string $path,
        string $ip,
        ?string $userAgent,
        ?string $referer,
        string $ownHost,
        \DateTimeImmutable $occurredOn,
    ): self {
        return new self($path, $ip, $userAgent, $referer, $ownHost, $occurredOn);
    }
}
