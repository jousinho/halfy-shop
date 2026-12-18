<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Application\Analytics\Shared\AnalyticsReadModel;
use App\Domain\Analytics\ValueObject\DateRange;
use App\Domain\Analytics\ValueObject\InteractionType;
use App\Domain\Analytics\ValueObject\TrafficSource;
use Doctrine\DBAL\Connection;

final class DbalAnalyticsReadModel implements AnalyticsReadModel
{
    /**
     * Plain SQL on purpose: production runs MariaDB 5.5 (no CTEs, no window functions).
     * Visitor-level breakdowns use is_landing = 1, i.e. the first page view of each daily visitor.
     */
    public function __construct(private readonly Connection $connection) {}

    public function summary(DateRange $range): array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT COUNT(*) AS page_views,
                    COALESCE(SUM(is_landing), 0) AS visitors,
                    COALESCE(SUM(is_landing = 1 AND source = :instagram), 0) AS instagram_visitors
            FROM page_views
            WHERE occurred_on >= :from AND occurred_on < :to',
            $this->rangeParams($range) + ['instagram' => TrafficSource::Instagram->value],
        );

        return [
            'pageViews'         => (int) ($row['page_views'] ?? 0),
            'visitors'          => (int) ($row['visitors'] ?? 0),
            'instagramVisitors' => (int) ($row['instagram_visitors'] ?? 0),
        ];
    }

    public function dailyVisits(DateRange $range): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT DATE(occurred_on) AS day,
                    COUNT(*) AS page_views,
                    SUM(is_landing) AS visitors,
                    SUM(is_landing = 1 AND source = :instagram) AS instagram_visitors
            FROM page_views
            WHERE occurred_on >= :from AND occurred_on < :to
            GROUP BY DATE(occurred_on)
            ORDER BY day',
            $this->rangeParams($range) + ['instagram' => TrafficSource::Instagram->value],
        );

        return array_map(fn (array $row) => [
            'day'               => (string) $row['day'],
            'pageViews'         => (int) $row['page_views'],
            'visitors'          => (int) $row['visitors'],
            'instagramVisitors' => (int) $row['instagram_visitors'],
        ], $rows);
    }

    public function hourlyVisits(\DateTimeImmutable $day): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT HOUR(occurred_on) AS hour,
                    COUNT(*) AS page_views,
                    SUM(is_landing) AS visitors,
                    SUM(is_landing = 1 AND source = :instagram) AS instagram_visitors
            FROM page_views
            WHERE occurred_on >= :from AND occurred_on < :to
            GROUP BY HOUR(occurred_on)
            ORDER BY hour',
            $this->rangeParams(DateRange::create($day, $day)) + ['instagram' => TrafficSource::Instagram->value],
        );

        return array_map(fn (array $row) => [
            'hour'              => (int) $row['hour'],
            'pageViews'         => (int) $row['page_views'],
            'visitors'          => (int) $row['visitors'],
            'instagramVisitors' => (int) $row['instagram_visitors'],
        ], $rows);
    }

    public function visitorsBySource(DateRange $range): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT source, COUNT(*) AS visitors
            FROM page_views
            WHERE is_landing = 1 AND occurred_on >= :from AND occurred_on < :to
            GROUP BY source
            ORDER BY visitors DESC, source',
            $this->rangeParams($range),
        );

        return array_map(fn (array $row) => [
            'source'   => (string) $row['source'],
            'visitors' => (int) $row['visitors'],
        ], $rows);
    }

    public function visitorsByReferrerHost(DateRange $range, int $limit): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT referrer_host AS host, MIN(source) AS source, COUNT(*) AS visitors
            FROM page_views
            WHERE is_landing = 1 AND referrer_host IS NOT NULL AND occurred_on >= :from AND occurred_on < :to
            GROUP BY referrer_host
            ORDER BY visitors DESC, host
            LIMIT ' . $limit,
            $this->rangeParams($range),
        );

        return array_map(fn (array $row) => [
            'host'     => (string) $row['host'],
            'source'   => (string) $row['source'],
            'visitors' => (int) $row['visitors'],
        ], $rows);
    }

    public function visitorsByCountry(DateRange $range): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT country_code, COUNT(*) AS visitors
            FROM page_views
            WHERE is_landing = 1 AND occurred_on >= :from AND occurred_on < :to
            GROUP BY country_code
            ORDER BY visitors DESC, country_code',
            $this->rangeParams($range),
        );

        return array_map(fn (array $row) => [
            'countryCode' => $row['country_code'] !== null ? (string) $row['country_code'] : null,
            'visitors'    => (int) $row['visitors'],
        ], $rows);
    }

    public function visitorsByDevice(DateRange $range): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT device, COUNT(*) AS visitors
            FROM page_views
            WHERE is_landing = 1 AND occurred_on >= :from AND occurred_on < :to
            GROUP BY device
            ORDER BY visitors DESC, device',
            $this->rangeParams($range),
        );

        return array_map(fn (array $row) => [
            'device'   => (string) $row['device'],
            'visitors' => (int) $row['visitors'],
        ], $rows);
    }

    public function topPages(DateRange $range, int $limit): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT path, COUNT(*) AS page_views, COUNT(DISTINCT visitor_hash) AS visitors
            FROM page_views
            WHERE occurred_on >= :from AND occurred_on < :to
            GROUP BY path
            ORDER BY page_views DESC, path
            LIMIT ' . $limit,
            $this->rangeParams($range),
        );

        return array_map(fn (array $row) => [
            'path'      => (string) $row['path'],
            'pageViews' => (int) $row['page_views'],
            'visitors'  => (int) $row['visitors'],
        ], $rows);
    }

    public function topArtworks(DateRange $range, InteractionType $type, int $limit): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT i.artwork_id,
                    MAX(a.title) AS title,
                    MAX(a.image_filename) AS image_filename,
                    COUNT(DISTINCT i.id) AS interactions,
                    COUNT(DISTINCT i.visitor_hash) AS visitors,
                    COUNT(DISTINCT CASE WHEN l.source = :instagram THEN i.visitor_hash END) AS instagram_visitors
            FROM artwork_interactions i
            LEFT JOIN artworks a ON a.id = i.artwork_id
            LEFT JOIN page_views l ON l.visitor_hash = i.visitor_hash AND l.is_landing = 1
            WHERE i.type = :type AND i.occurred_on >= :from AND i.occurred_on < :to
            GROUP BY i.artwork_id
            ORDER BY interactions DESC, visitors DESC, i.artwork_id
            LIMIT ' . $limit,
            $this->rangeParams($range) + ['type' => $type->value, 'instagram' => TrafficSource::Instagram->value],
        );

        return array_map(fn (array $row) => [
            'artworkId'         => (string) $row['artwork_id'],
            'title'             => $row['title'] !== null ? (string) $row['title'] : null,
            'imageFilename'     => $row['image_filename'] !== null ? (string) $row['image_filename'] : null,
            'interactions'      => (int) $row['interactions'],
            'visitors'          => (int) $row['visitors'],
            'instagramVisitors' => (int) $row['instagram_visitors'],
        ], $rows);
    }

    public function countInteractions(DateRange $range, InteractionType $type): int
    {
        return (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM artwork_interactions WHERE type = :type AND occurred_on >= :from AND occurred_on < :to',
            $this->rangeParams($range) + ['type' => $type->value],
        );
    }

    /** @return array{from: string, to: string} */
    private function rangeParams(DateRange $range): array
    {
        return [
            'from' => $range->from()->format('Y-m-d H:i:s'),
            'to'   => $range->toExclusive()->format('Y-m-d H:i:s'),
        ];
    }
}
