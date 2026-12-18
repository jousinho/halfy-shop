<?php

declare(strict_types=1);

namespace App\Application\Analytics\PurgeAnalytics;

use App\Domain\Analytics\Repository\ArtworkInteractionRepository;
use App\Domain\Analytics\Repository\PageViewRepository;

final class PurgeAnalyticsService
{
    public function __construct(
        private readonly PageViewRepository $pageViewRepository,
        private readonly ArtworkInteractionRepository $interactionRepository,
    ) {}

    /** @return array{pageViews: int, interactions: int} */
    public function execute(\DateTimeImmutable $olderThan): array
    {
        return [
            'pageViews'    => $this->pageViewRepository->deleteOlderThan($olderThan),
            'interactions' => $this->interactionRepository->deleteOlderThan($olderThan),
        ];
    }
}
