<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Analytics;

use App\Application\Analytics\PurgeAnalytics\PurgeAnalyticsService;
use App\Domain\Analytics\Repository\ArtworkInteractionRepository;
use App\Domain\Analytics\Repository\PageViewRepository;
use PHPUnit\Framework\TestCase;

final class PurgeAnalyticsServiceTest extends TestCase
{
    public function test_purge_analytics__with_a_date__should_delete_both_tables_before_it_and_report_counts(): void
    {
        $date         = new \DateTimeImmutable('2025-01-01');
        $pageViews    = $this->createMock(PageViewRepository::class);
        $interactions = $this->createMock(ArtworkInteractionRepository::class);

        $pageViews->expects($this->once())->method('deleteOlderThan')->with($date)->willReturn(120);
        $interactions->expects($this->once())->method('deleteOlderThan')->with($date)->willReturn(30);

        $result = (new PurgeAnalyticsService($pageViews, $interactions))->execute($date);

        $this->assertSame(['pageViews' => 120, 'interactions' => 30], $result);
    }
}
