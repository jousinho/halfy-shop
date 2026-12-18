<?php

declare(strict_types=1);

namespace App\Application\Analytics\GetStats;

use App\Application\Analytics\Shared\AnalyticsReadModel;
use App\Domain\Analytics\ValueObject\DateRange;
use App\Domain\Analytics\ValueObject\InteractionType;
use App\Domain\Analytics\ValueObject\TrafficSource;

final class GetStatsService
{
    private const REFERRERS_LIMIT = 15;
    private const PAGES_LIMIT     = 15;
    private const ARTWORKS_LIMIT  = 10;

    public function __construct(private readonly AnalyticsReadModel $readModel) {}

    public function execute(GetStatsQuery $query): StatsDto
    {
        $range               = $query->range;
        $sources             = $this->sourcesWithKnownOrigin($range);
        $knownOriginVisitors = $this->sumVisitors($sources);
        $summary             = $this->buildSummary($range, $knownOriginVisitors);
        $visitors            = $summary['visitors'];

        return StatsDto::create(
            $range,
            $summary,
            $this->timelineGranularity($range),
            $this->buildTimeline($range),
            $this->withShare($sources, $knownOriginVisitors),
            $this->readModel->visitorsByReferrerHost($range, self::REFERRERS_LIMIT),
            $this->withShare($this->readModel->visitorsByCountry($range), $visitors),
            $this->withShare($this->readModel->visitorsByDevice($range), $visitors),
            $this->readModel->topPages($range, self::PAGES_LIMIT),
            $this->readModel->topArtworks($range, InteractionType::ArtworkOpened, self::ARTWORKS_LIMIT),
            $this->readModel->topArtworks($range, InteractionType::ShopClicked, self::ARTWORKS_LIMIT),
        );
    }

    /**
     * Internal is only a landing source when a visit spans midnight or comes from an old tab:
     * the real origin is unknown, so it is left out of the origin breakdown and its percentages.
     *
     * @return list<array{source: string, visitors: int}>
     */
    private function sourcesWithKnownOrigin(DateRange $range): array
    {
        return array_values(array_filter(
            $this->readModel->visitorsBySource($range),
            fn (array $row) => $row['source'] !== TrafficSource::Internal->value,
        ));
    }

    /** @param list<array{visitors: int}> $rows */
    private function sumVisitors(array $rows): int
    {
        return array_sum(array_column($rows, 'visitors'));
    }

    /** @return array{pageViews: int, visitors: int, instagramVisitors: int, instagramShare: float, pagesPerVisit: float, artworkOpens: int, shopClicks: int} */
    private function buildSummary(DateRange $range, int $visitorsWithKnownOrigin): array
    {
        ['pageViews' => $pageViews, 'visitors' => $visitors, 'instagramVisitors' => $instagramVisitors] = $this->readModel->summary($range);

        return [
            'pageViews'         => $pageViews,
            'visitors'          => $visitors,
            'instagramVisitors' => $instagramVisitors,
            'instagramShare'    => $this->percentage($instagramVisitors, $visitorsWithKnownOrigin),
            'pagesPerVisit'     => $visitors > 0 ? round($pageViews / $visitors, 1) : 0.0,
            'artworkOpens'      => $this->readModel->countInteractions($range, InteractionType::ArtworkOpened),
            'shopClicks'        => $this->readModel->countInteractions($range, InteractionType::ShopClicked),
        ];
    }

    /** @return 'day'|'hour' */
    private function timelineGranularity(DateRange $range): string
    {
        return $range->isSingleDay() ? 'hour' : 'day';
    }

    /** @return list<array{key: string, label: string, pageViews: int, visitors: int, instagramVisitors: int}> */
    private function buildTimeline(DateRange $range): array
    {
        return $range->isSingleDay()
            ? $this->hourlyTimeline($range->from())
            : $this->dailyTimeline($range);
    }

    /** @return list<array{key: string, label: string, pageViews: int, visitors: int, instagramVisitors: int}> */
    private function dailyTimeline(DateRange $range): array
    {
        $rowsByDay = array_column($this->readModel->dailyVisits($range), null, 'day');

        return array_map(
            fn (\DateTimeImmutable $day) => $this->timelinePoint(
                $day->format('Y-m-d'),
                $day->format('d/m'),
                $rowsByDay[$day->format('Y-m-d')] ?? null,
            ),
            $range->days(),
        );
    }

    /** @return list<array{key: string, label: string, pageViews: int, visitors: int, instagramVisitors: int}> */
    private function hourlyTimeline(\DateTimeImmutable $day): array
    {
        $rowsByHour = array_column($this->readModel->hourlyVisits($day), null, 'hour');

        return array_map(
            fn (int $hour) => $this->timelinePoint((string) $hour, sprintf('%02d h', $hour), $rowsByHour[$hour] ?? null),
            range(0, 23),
        );
    }

    /**
     * @param array{pageViews: int, visitors: int, instagramVisitors: int}|null $row
     * @return array{key: string, label: string, pageViews: int, visitors: int, instagramVisitors: int}
     */
    private function timelinePoint(string $key, string $label, ?array $row): array
    {
        return [
            'key'               => $key,
            'label'             => $label,
            'pageViews'         => $row['pageViews'] ?? 0,
            'visitors'          => $row['visitors'] ?? 0,
            'instagramVisitors' => $row['instagramVisitors'] ?? 0,
        ];
    }

    /**
     * @template T of array{visitors: int}
     * @param list<T> $rows
     * @return list<T&array{share: float}>
     */
    private function withShare(array $rows, int $total): array
    {
        return array_map(
            fn (array $row) => $row + ['share' => $this->percentage($row['visitors'], $total)],
            $rows,
        );
    }

    private function percentage(int $part, int $total): float
    {
        return $total > 0 ? round($part * 100 / $total, 1) : 0.0;
    }
}
