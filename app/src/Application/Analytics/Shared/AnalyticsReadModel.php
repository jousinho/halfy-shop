<?php

declare(strict_types=1);

namespace App\Application\Analytics\Shared;

use App\Domain\Analytics\ValueObject\DateRange;
use App\Domain\Analytics\ValueObject\InteractionType;

/**
 * A visitor is attributed to the source, country and device of their first page view of the day.
 */
interface AnalyticsReadModel
{
    /** @return array{pageViews: int, visitors: int, instagramVisitors: int} */
    public function summary(DateRange $range): array;

    /** @return list<array{day: string, pageViews: int, visitors: int, instagramVisitors: int}> */
    public function dailyVisits(DateRange $range): array;

    /** @return list<array{hour: int, pageViews: int, visitors: int, instagramVisitors: int}> */
    public function hourlyVisits(\DateTimeImmutable $day): array;

    /** @return list<array{source: string, visitors: int}> */
    public function visitorsBySource(DateRange $range): array;

    /** @return list<array{host: string, source: string, visitors: int}> */
    public function visitorsByReferrerHost(DateRange $range, int $limit): array;

    /** @return list<array{countryCode: ?string, visitors: int}> */
    public function visitorsByCountry(DateRange $range): array;

    /** @return list<array{device: string, visitors: int}> */
    public function visitorsByDevice(DateRange $range): array;

    /** @return list<array{path: string, pageViews: int, visitors: int}> */
    public function topPages(DateRange $range, int $limit): array;

    /** @return list<array{artworkId: string, title: ?string, imageFilename: ?string, interactions: int, visitors: int, instagramVisitors: int}> */
    public function topArtworks(DateRange $range, InteractionType $type, int $limit): array;

    public function countInteractions(DateRange $range, InteractionType $type): int;
}
