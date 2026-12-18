<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Repository;

use App\Domain\Analytics\Entity\PageView;
use App\Domain\Analytics\ValueObject\VisitorHash;

interface PageViewRepository
{
    public function save(PageView $pageView): void;

    public function existsForVisitor(VisitorHash $visitorHash): bool;

    public function deleteOlderThan(\DateTimeImmutable $date): int;
}
