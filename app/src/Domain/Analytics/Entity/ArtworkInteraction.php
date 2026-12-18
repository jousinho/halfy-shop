<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Entity;

use App\Domain\Analytics\ValueObject\ArtworkInteractionId;
use App\Domain\Analytics\ValueObject\InteractionType;
use App\Domain\Analytics\ValueObject\VisitorHash;
use App\Domain\Artwork\ValueObject\ArtworkId;
use Doctrine\ORM\Mapping as ORM;

/**
 * No foreign key to artworks on purpose: stats survive when an artwork is deleted.
 */
#[ORM\Entity]
#[ORM\Table(name: 'artwork_interactions')]
#[ORM\Index(name: 'idx_artwork_interactions_occurred_on', columns: ['occurred_on'])]
#[ORM\Index(name: 'idx_artwork_interactions_visitor', columns: ['visitor_hash', 'type', 'artwork_id'])]
class ArtworkInteraction
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $occurredOn;

    #[ORM\Column(type: 'string', length: 20, enumType: InteractionType::class)]
    private InteractionType $type;

    #[ORM\Column(type: 'string', length: 36)]
    private string $artworkId;

    #[ORM\Column(type: 'string', length: 64)]
    private string $visitorHash;

    private function __construct(
        ArtworkInteractionId $id,
        \DateTimeImmutable $occurredOn,
        InteractionType $type,
        ArtworkId $artworkId,
        VisitorHash $visitorHash,
    ) {
        $this->id          = $id->value();
        $this->occurredOn  = $occurredOn;
        $this->type        = $type;
        $this->artworkId   = $artworkId->value();
        $this->visitorHash = $visitorHash->value();
    }

    public static function create(
        ArtworkInteractionId $id,
        \DateTimeImmutable $occurredOn,
        InteractionType $type,
        ArtworkId $artworkId,
        VisitorHash $visitorHash,
    ): self {
        return new self($id, $occurredOn, $type, $artworkId, $visitorHash);
    }

    public function id(): ArtworkInteractionId
    {
        return ArtworkInteractionId::create($this->id);
    }

    public function occurredOn(): \DateTimeImmutable
    {
        return $this->occurredOn;
    }

    public function type(): InteractionType
    {
        return $this->type;
    }

    public function artworkId(): ArtworkId
    {
        return ArtworkId::create($this->artworkId);
    }

    public function visitorHash(): VisitorHash
    {
        return VisitorHash::create($this->visitorHash);
    }
}
