<?php

declare(strict_types=1);

namespace App\Application\Analytics\RecordArtworkInteraction;

final class RecordArtworkInteractionCommand
{
    private function __construct(
        public readonly string $type,
        public readonly string $artworkId,
        public readonly string $ip,
        public readonly ?string $userAgent,
        public readonly \DateTimeImmutable $occurredOn,
    ) {}

    public static function create(
        string $type,
        string $artworkId,
        string $ip,
        ?string $userAgent,
        \DateTimeImmutable $occurredOn,
    ): self {
        return new self($type, $artworkId, $ip, $userAgent, $occurredOn);
    }
}
