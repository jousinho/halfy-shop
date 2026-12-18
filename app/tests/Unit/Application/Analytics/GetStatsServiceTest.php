<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Analytics;

use App\Application\Analytics\GetStats\GetStatsQuery;
use App\Application\Analytics\GetStats\GetStatsService;
use App\Application\Analytics\Shared\AnalyticsReadModel;
use App\Domain\Analytics\ValueObject\DateRange;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
final class GetStatsServiceTest extends TestCase
{
    public function test_get_stats__when_range_is_a_week_with_gaps__should_fill_every_day_with_zeros(): void
    {
        $readModel = $this->stubWith('dailyVisits', [
            ['day' => '2026-12-14', 'pageViews' => 9, 'visitors' => 3, 'instagramVisitors' => 2],
        ]);

        $stats = (new GetStatsService($readModel))->execute($this->queryFor('2026-12-12', '2026-12-18'));

        $this->assertSame('day', $stats->timelineGranularity);
        $this->assertCount(7, $stats->timeline);
        $this->assertSame(0, $stats->timeline[0]['visitors']);
        $this->assertSame(['key' => '2026-12-14', 'label' => '14/12', 'pageViews' => 9, 'visitors' => 3, 'instagramVisitors' => 2], $stats->timeline[2]);
    }

    public function test_get_stats__when_range_is_single_day__should_return_24_hourly_points(): void
    {
        $readModel = $this->stubWith('hourlyVisits', [
            ['hour' => 19, 'pageViews' => 20, 'visitors' => 8, 'instagramVisitors' => 7],
        ]);

        $stats = (new GetStatsService($readModel))->execute($this->queryFor('2026-12-18', '2026-12-18'));

        $this->assertSame('hour', $stats->timelineGranularity);
        $this->assertCount(24, $stats->timeline);
        $this->assertSame(7, $stats->timeline[19]['instagramVisitors']);
        $this->assertSame('19 h', $stats->timeline[19]['label']);
    }

    public function test_get_stats__with_visitors__should_compute_instagram_share_and_pages_per_visit(): void
    {
        $readModel = $this->stubWith('summary', ['pageViews' => 30, 'visitors' => 8, 'instagramVisitors' => 2], [
            'visitorsBySource' => [['source' => 'instagram', 'visitors' => 2], ['source' => 'direct', 'visitors' => 6]],
        ]);

        $stats = (new GetStatsService($readModel))->execute($this->queryFor('2026-12-12', '2026-12-18'));

        $this->assertSame(25.0, $stats->summary['instagramShare']);
        $this->assertSame(3.8, $stats->summary['pagesPerVisit']);
    }

    public function test_get_stats__when_there_are_no_visitors__should_not_divide_by_zero(): void
    {
        $stats = (new GetStatsService($this->stubWith('countInteractions', 0)))->execute($this->queryFor('2026-12-12', '2026-12-18'));

        $this->assertSame(0.0, $stats->summary['instagramShare']);
        $this->assertSame(0.0, $stats->summary['pagesPerVisit']);
    }

    public function test_get_stats__when_sources_include_internal__should_hide_it_and_shares_should_add_up_to_100(): void
    {
        $readModel = $this->stubWith('summary', ['pageViews' => 10, 'visitors' => 5, 'instagramVisitors' => 3], [
            'visitorsBySource' => [
                ['source' => 'instagram', 'visitors' => 3],
                ['source' => 'direct', 'visitors' => 1],
                ['source' => 'internal', 'visitors' => 1],
            ],
        ]);

        $stats = (new GetStatsService($readModel))->execute($this->queryFor('2026-12-12', '2026-12-18'));

        $this->assertSame([
            ['source' => 'instagram', 'visitors' => 3, 'share' => 75.0],
            ['source' => 'direct', 'visitors' => 1, 'share' => 25.0],
        ], $stats->sources);
        $this->assertSame(75.0, $stats->summary['instagramShare']);
    }

    /** @param array<string, mixed> $extra */
    private function stubWith(string $method, mixed $value, array $extra = []): AnalyticsReadModel
    {
        $overrides = [$method => $value] + $extra;
        $defaults  = [
            'summary'                => ['pageViews' => 0, 'visitors' => 0, 'instagramVisitors' => 0],
            'dailyVisits'            => [],
            'hourlyVisits'           => [],
            'visitorsBySource'       => [],
            'visitorsByReferrerHost' => [],
            'visitorsByCountry'      => [],
            'visitorsByDevice'       => [],
            'topPages'               => [],
            'topArtworks'            => [],
            'countInteractions'      => 0,
        ];

        $stub = $this->createStub(AnalyticsReadModel::class);
        foreach ($overrides + $defaults as $name => $return) {
            $stub->method($name)->willReturn($return);
        }

        return $stub;
    }

    private function queryFor(string $from, string $to): GetStatsQuery
    {
        return GetStatsQuery::create(DateRange::create(new \DateTimeImmutable($from), new \DateTimeImmutable($to)));
    }
}
