<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Repository;

use App\Domain\Analytics\Entity\ArtworkInteraction;
use App\Domain\Analytics\ValueObject\InteractionType;
use App\Domain\Analytics\ValueObject\VisitorHash;
use App\Domain\Artwork\ValueObject\ArtworkId;

interface ArtworkInteractionRepository
{
    public function save(ArtworkInteraction $interaction): void;

    public function existsSince(
        VisitorHash $visitorHash,
        InteractionType $type,
        ArtworkId $artworkId,
        \DateTimeImmutable $since,
    ): bool;

    public function deleteOlderThan(\DateTimeImmutable $date): int;
}
