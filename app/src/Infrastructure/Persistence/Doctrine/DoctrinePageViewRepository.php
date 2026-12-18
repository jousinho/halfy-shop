<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Analytics\Entity\PageView;
use App\Domain\Analytics\Repository\PageViewRepository;
use App\Domain\Analytics\ValueObject\VisitorHash;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrinePageViewRepository implements PageViewRepository
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function save(PageView $pageView): void
    {
        $this->em->persist($pageView);
        $this->em->flush();
    }

    public function existsForVisitor(VisitorHash $visitorHash): bool
    {
        $found = $this->em->createQueryBuilder()
            ->select('p.id')
            ->from(PageView::class, 'p')
            ->where('p.visitorHash = :hash')
            ->setParameter('hash', $visitorHash->value())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $found !== null;
    }

    public function deleteOlderThan(\DateTimeImmutable $date): int
    {
        return (int) $this->em->createQueryBuilder()
            ->delete(PageView::class, 'p')
            ->where('p.occurredOn < :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }
}
