<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Analytics\Entity\ArtworkInteraction;
use App\Domain\Analytics\Repository\ArtworkInteractionRepository;
use App\Domain\Analytics\ValueObject\InteractionType;
use App\Domain\Analytics\ValueObject\VisitorHash;
use App\Domain\Artwork\ValueObject\ArtworkId;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineArtworkInteractionRepository implements ArtworkInteractionRepository
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function save(ArtworkInteraction $interaction): void
    {
        $this->em->persist($interaction);
        $this->em->flush();
    }

    public function existsSince(
        VisitorHash $visitorHash,
        InteractionType $type,
        ArtworkId $artworkId,
        \DateTimeImmutable $since,
    ): bool {
        $count = $this->em->createQueryBuilder()
            ->select('COUNT(i.id)')
            ->from(ArtworkInteraction::class, 'i')
            ->where('i.visitorHash = :hash')
            ->andWhere('i.type = :type')
            ->andWhere('i.artworkId = :artworkId')
            ->andWhere('i.occurredOn >= :since')
            ->setParameter('hash', $visitorHash->value())
            ->setParameter('type', $type)
            ->setParameter('artworkId', $artworkId->value())
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count > 0;
    }

    public function deleteOlderThan(\DateTimeImmutable $date): int
    {
        return (int) $this->em->createQueryBuilder()
            ->delete(ArtworkInteraction::class, 'i')
            ->where('i.occurredOn < :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }
}
