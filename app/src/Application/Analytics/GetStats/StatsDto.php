<?php

declare(strict_types=1);

namespace App\Application\Analytics\GetStats;

use App\Domain\Analytics\ValueObject\DateRange;

final class StatsDto
{
    /**
     * @param array{pageViews: int, visitors: int, instagramVisitors: int, instagramShare: float, pagesPerVisit: float, artworkOpens: int, shopClicks: int} $summary
     * @param 'day'|'hour' $timelineGranularity
     * @param list<array{key: string, label: string, pageViews: int, visitors: int, instagramVisitors: int}> $timeline
     * @param list<array{source: string, visitors: int, share: float}> $sources
     * @param list<array{host: string, source: string, visitors: int}> $referrers
     * @param list<array{countryCode: ?string, visitors: int, share: float}> $countries
     * @param list<array{device: string, visitors: int, share: float}> $devices
     * @param list<array{path: string, pageViews: int, visitors: int}> $pages
     * @param list<array{artworkId: string, title: ?string, imageFilename: ?string, interactions: int, visitors: int, instagramVisitors: int}> $topOpenedArtworks
     * @param list<array{artworkId: string, title: ?string, imageFilename: ?string, interactions: int, visitors: int, instagramVisitors: int}> $topShopClickedArtworks
     */
    private function __construct(
        public readonly DateRange $range,
        public readonly array $summary,
        public readonly string $timelineGranularity,
        public readonly array $timeline,
        public readonly array $sources,
        public readonly array $referrers,
        public readonly array $countries,
        public readonly array $devices,
        public readonly array $pages,
        public readonly array $topOpenedArtworks,
        public readonly array $topShopClickedArtworks,
    ) {}

    /**
     * @param array{pageViews: int, visitors: int, instagramVisitors: int, instagramShare: float, pagesPerVisit: float, artworkOpens: int, shopClicks: int} $summary
     * @param 'day'|'hour' $timelineGranularity
     * @param list<array{key: string, label: string, pageViews: int, visitors: int, instagramVisitors: int}> $timeline
     * @param list<array{source: string, visitors: int, share: float}> $sources
     * @param list<array{host: string, source: string, visitors: int}> $referrers
     * @param list<array{countryCode: ?string, visitors: int, share: float}> $countries
     * @param list<array{device: string, visitors: int, share: float}> $devices
     * @param list<array{path: string, pageViews: int, visitors: int}> $pages
     * @param list<array{artworkId: string, title: ?string, imageFilename: ?string, interactions: int, visitors: int, instagramVisitors: int}> $topOpenedArtworks
     * @param list<array{artworkId: string, title: ?string, imageFilename: ?string, interactions: int, visitors: int, instagramVisitors: int}> $topShopClickedArtworks
     */
    public static function create(
        DateRange $range,
        array $summary,
        string $timelineGranularity,
        array $timeline,
        array $sources,
        array $referrers,
        array $countries,
        array $devices,
        array $pages,
        array $topOpenedArtworks,
        array $topShopClickedArtworks,
    ): self {
        return new self(
            $range, $summary, $timelineGranularity, $timeline, $sources, $referrers,
            $countries, $devices, $pages, $topOpenedArtworks, $topShopClickedArtworks,
        );
    }

    public function maxTimelineVisitors(): int
    {
        return max([0, ...array_column($this->timeline, 'visitors')]);
    }
}
