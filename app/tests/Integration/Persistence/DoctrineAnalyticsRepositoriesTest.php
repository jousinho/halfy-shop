<?php

declare(strict_types=1);

namespace App\Tests\Integration\Persistence;

use App\Domain\Analytics\Entity\ArtworkInteraction;
use App\Domain\Analytics\Entity\PageView;
use App\Domain\Analytics\Repository\ArtworkInteractionRepository;
use App\Domain\Analytics\Repository\PageViewRepository;
use App\Domain\Analytics\ValueObject\ArtworkInteractionId;
use App\Domain\Analytics\ValueObject\DeviceType;
use App\Domain\Analytics\ValueObject\InteractionType;
use App\Domain\Analytics\ValueObject\PageViewId;
use App\Domain\Analytics\ValueObject\TrafficOrigin;
use App\Domain\Analytics\ValueObject\TrafficSource;
use App\Domain\Analytics\ValueObject\VisitorHash;
use App\Domain\Artwork\ValueObject\ArtworkId;
use App\Tests\Integration\IntegrationTestCase;
use Doctrine\DBAL\Connection;

final class DoctrineAnalyticsRepositoriesTest extends IntegrationTestCase
{
    private PageViewRepository $pageViews;
    private ArtworkInteractionRepository $interactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pageViews    = $this->getService(PageViewRepository::class);
        $this->interactions = $this->getService(ArtworkInteractionRepository::class);
    }

    public function test_exists_for_visitor__when_visitor_has_a_page_view__should_return_true(): void
    {
        $this->savePageView('ana', '2026-12-18 10:00');

        $this->assertTrue($this->pageViews->existsForVisitor($this->hashFor('ana', '2026-12-18')));
    }

    public function test_exists_for_visitor__when_visitor_only_visited_yesterday__should_return_false(): void
    {
        $this->savePageView('ana', '2026-12-17 10:00');

        $this->assertFalse($this->pageViews->existsForVisitor($this->hashFor('ana', '2026-12-18')));
    }

    public function test_delete_page_views_older_than__with_mixed_dates__should_only_delete_older_ones(): void
    {
        $this->savePageView('ana', '2024-12-31 23:59');
        $this->savePageView('luis', '2025-01-01 00:00');

        $deleted = $this->pageViews->deleteOlderThan(new \DateTimeImmutable('2025-01-01'));

        $this->assertSame(1, $deleted);
        $this->assertSame(1, $this->countRows('page_views'));
    }

    public function test_exists_since__when_same_interaction_is_recent__should_return_true(): void
    {
        $artworkId = ArtworkId::generate();
        $this->saveInteraction('ana', '2026-12-18 19:06:00', InteractionType::ArtworkOpened, $artworkId);

        $hash = $this->hashFor('ana', '2026-12-18');

        $this->assertTrue($this->interactions->existsSince($hash, InteractionType::ArtworkOpened, $artworkId, new \DateTimeImmutable('2026-12-18 19:05:40')));
    }

    public function test_exists_since__when_interaction_is_older_than_window__should_return_false(): void
    {
        $artworkId = ArtworkId::generate();
        $this->saveInteraction('ana', '2026-12-18 19:06:00', InteractionType::ArtworkOpened, $artworkId);

        $hash = $this->hashFor('ana', '2026-12-18');

        $this->assertFalse($this->interactions->existsSince($hash, InteractionType::ArtworkOpened, $artworkId, new \DateTimeImmutable('2026-12-18 19:06:01')));
    }

    public function test_exists_since__when_interaction_type_differs__should_return_false(): void
    {
        $artworkId = ArtworkId::generate();
        $this->saveInteraction('ana', '2026-12-18 19:06:00', InteractionType::ArtworkOpened, $artworkId);

        $hash = $this->hashFor('ana', '2026-12-18');

        $this->assertFalse($this->interactions->existsSince($hash, InteractionType::ShopClicked, $artworkId, new \DateTimeImmutable('2026-12-18 19:00')));
    }

    public function test_delete_interactions_older_than__with_mixed_dates__should_only_delete_older_ones(): void
    {
        $this->saveInteraction('ana', '2024-12-31 23:59', InteractionType::ArtworkOpened, ArtworkId::generate());
        $this->saveInteraction('ana', '2025-01-01 00:00', InteractionType::ArtworkOpened, ArtworkId::generate());

        $deleted = $this->interactions->deleteOlderThan(new \DateTimeImmutable('2025-01-01'));

        $this->assertSame(1, $deleted);
        $this->assertSame(1, $this->countRows('artwork_interactions'));
    }

    private function savePageView(string $visitor, string $at): void
    {
        $occurredOn = new \DateTimeImmutable($at);

        $this->pageViews->save(PageView::create(
            PageViewId::generate(),
            $occurredOn,
            '/es/',
            TrafficOrigin::create(TrafficSource::Direct, null),
            'ES',
            DeviceType::Mobile,
            $this->hashFor($visitor, $occurredOn->format('Y-m-d')),
            true,
        ));
    }

    private function saveInteraction(string $visitor, string $at, InteractionType $type, ArtworkId $artworkId): void
    {
        $occurredOn = new \DateTimeImmutable($at);

        $this->interactions->save(ArtworkInteraction::create(
            ArtworkInteractionId::generate(),
            $occurredOn,
            $type,
            $artworkId,
            $this->hashFor($visitor, $occurredOn->format('Y-m-d')),
        ));
    }

    private function hashFor(string $visitor, string $day): VisitorHash
    {
        return VisitorHash::compute('test', new \DateTimeImmutable($day), $visitor, 'UA');
    }

    private function countRows(string $table): int
    {
        return (int) $this->getService(Connection::class)->fetchOne('SELECT COUNT(*) FROM ' . $table);
    }
}
