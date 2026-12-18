<?php

declare(strict_types=1);

namespace App\Tests\Integration\Persistence;

use App\Application\Analytics\Shared\AnalyticsReadModel;
use App\Domain\Analytics\Entity\ArtworkInteraction;
use App\Domain\Analytics\Entity\PageView;
use App\Domain\Analytics\Repository\ArtworkInteractionRepository;
use App\Domain\Analytics\Repository\PageViewRepository;
use App\Domain\Analytics\ValueObject\ArtworkInteractionId;
use App\Domain\Analytics\ValueObject\DateRange;
use App\Domain\Analytics\ValueObject\DeviceType;
use App\Domain\Analytics\ValueObject\InteractionType;
use App\Domain\Analytics\ValueObject\PageViewId;
use App\Domain\Analytics\ValueObject\TrafficOrigin;
use App\Domain\Analytics\ValueObject\TrafficSource;
use App\Domain\Analytics\ValueObject\VisitorHash;
use App\Domain\Artwork\Entity\Artwork;
use App\Domain\Artwork\Repository\ArtworkRepository;
use App\Domain\Artwork\ValueObject\ArtworkId;
use App\Domain\Artwork\ValueObject\ArtworkTitle;
use App\Tests\Integration\IntegrationTestCase;

final class DbalAnalyticsReadModelTest extends IntegrationTestCase
{
    private AnalyticsReadModel $readModel;
    private PageViewRepository $pageViews;
    private ArtworkInteractionRepository $interactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->readModel    = $this->getService(AnalyticsReadModel::class);
        $this->pageViews    = $this->getService(PageViewRepository::class);
        $this->interactions = $this->getService(ArtworkInteractionRepository::class);
    }

    public function test_visitors_by_source__when_visitor_lands_from_instagram_then_browses__should_attribute_whole_visit_to_instagram(): void
    {
        $this->visit('ana', '2026-12-18 19:05', '/es/', TrafficSource::Instagram);
        $this->visit('ana', '2026-12-18 19:06', '/es/categoria/acuarela', TrafficSource::Internal);
        $this->visit('ana', '2026-12-18 19:08', '/es/sobre-mi', TrafficSource::Internal);

        $sources = $this->readModel->visitorsBySource($this->week());

        $this->assertSame([['source' => 'instagram', 'visitors' => 1]], $sources);
    }

    public function test_summary__when_same_visitor_views_several_pages__should_count_one_visitor(): void
    {
        $this->visit('ana', '2026-12-18 19:05', '/es/', TrafficSource::Instagram);
        $this->visit('ana', '2026-12-18 19:06', '/es/sobre-mi', TrafficSource::Internal);
        $this->visit('luis', '2026-12-18 10:00', '/es/', TrafficSource::Search);

        $summary = $this->readModel->summary($this->week());

        $this->assertSame(['pageViews' => 3, 'visitors' => 2, 'instagramVisitors' => 1], $summary);
    }

    public function test_summary__when_page_views_fall_outside_range__should_ignore_them(): void
    {
        $this->visit('ana', '2026-12-11 23:59', '/es/', TrafficSource::Instagram);
        $this->visit('luis', '2026-12-19 00:00', '/es/', TrafficSource::Instagram);

        $summary = $this->readModel->summary($this->week());

        $this->assertSame(0, $summary['pageViews']);
    }

    public function test_daily_visits__when_visitors_on_different_days__should_group_by_day(): void
    {
        $this->visit('ana', '2026-12-17 12:00', '/es/', TrafficSource::Instagram);
        $this->visit('luis', '2026-12-18 09:00', '/es/', TrafficSource::Direct);
        $this->visit('luis', '2026-12-18 09:01', '/es/sobre-mi', TrafficSource::Internal);

        $daily = $this->readModel->dailyVisits($this->week());

        $this->assertSame([
            ['day' => '2026-12-17', 'pageViews' => 1, 'visitors' => 1, 'instagramVisitors' => 1],
            ['day' => '2026-12-18', 'pageViews' => 2, 'visitors' => 1, 'instagramVisitors' => 0],
        ], $daily);
    }

    public function test_hourly_visits__when_instagram_spike_after_reel__should_show_it_in_that_hour(): void
    {
        $this->visit('ana', '2026-12-18 19:05', '/es/', TrafficSource::Instagram);
        $this->visit('luis', '2026-12-18 19:40', '/es/', TrafficSource::Instagram);
        $this->visit('eva', '2026-12-18 10:00', '/es/', TrafficSource::Direct);

        $hourly = array_column($this->readModel->hourlyVisits(new \DateTimeImmutable('2026-12-18')), null, 'hour');

        $this->assertSame(2, $hourly[19]['instagramVisitors']);
        $this->assertSame(0, $hourly[10]['instagramVisitors']);
    }

    public function test_visitors_by_referrer_host__when_referrals_exist__should_rank_hosts_by_visitors(): void
    {
        $this->visit('ana', '2026-12-18 10:00', '/es/', TrafficSource::Search, 'www.google.es');
        $this->visit('luis', '2026-12-18 11:00', '/es/', TrafficSource::Search, 'www.google.es');
        $this->visit('eva', '2026-12-18 12:00', '/es/', TrafficSource::Referral, 'blog.example.org');

        $hosts = $this->readModel->visitorsByReferrerHost($this->week(), 10);

        $this->assertSame([
            ['host' => 'www.google.es', 'source' => 'search', 'visitors' => 2],
            ['host' => 'blog.example.org', 'source' => 'referral', 'visitors' => 1],
        ], $hosts);
    }

    public function test_top_artworks__when_artwork_opened_by_instagram_visitor__should_count_and_join_title(): void
    {
        $artwork = $this->createArtwork('Gatos en acuarela');
        $this->visit('ana', '2026-12-18 19:05', '/es/', TrafficSource::Instagram);
        $this->visit('luis', '2026-12-18 20:00', '/es/', TrafficSource::Direct);
        $this->interact('ana', '2026-12-18 19:06', InteractionType::ArtworkOpened, $artwork->id());
        $this->interact('ana', '2026-12-18 19:10', InteractionType::ArtworkOpened, $artwork->id());
        $this->interact('luis', '2026-12-18 20:01', InteractionType::ArtworkOpened, $artwork->id());

        $top = $this->readModel->topArtworks($this->week(), InteractionType::ArtworkOpened, 10);

        $this->assertCount(1, $top);
        $this->assertSame('Gatos en acuarela', $top[0]['title']);
        $this->assertSame(3, $top[0]['interactions']);
        $this->assertSame(2, $top[0]['visitors']);
        $this->assertSame(1, $top[0]['instagramVisitors']);
    }

    public function test_top_artworks__when_artwork_was_deleted__should_keep_stats_with_null_title(): void
    {
        $this->visit('ana', '2026-12-18 19:05', '/es/', TrafficSource::Direct);
        $this->interact('ana', '2026-12-18 19:06', InteractionType::ShopClicked, ArtworkId::generate());

        $top = $this->readModel->topArtworks($this->week(), InteractionType::ShopClicked, 10);

        $this->assertNull($top[0]['title']);
        $this->assertSame(1, $this->readModel->countInteractions($this->week(), InteractionType::ShopClicked));
    }

    public function test_visitors_by_country__when_visitors_from_several_countries__should_count_landings_per_country(): void
    {
        $this->visit('ana', '2026-12-18 10:00', '/es/', TrafficSource::Instagram, country: 'ES');
        $this->visit('ana', '2026-12-18 10:01', '/es/sobre-mi', TrafficSource::Internal, country: 'ES');
        $this->visit('tom', '2026-12-18 11:00', '/en/', TrafficSource::Direct, country: 'GB');
        $this->visit('bot', '2026-12-18 12:00', '/es/', TrafficSource::Direct, country: null);

        $countries = $this->readModel->visitorsByCountry($this->week());

        $this->assertEqualsCanonicalizing([
            ['countryCode' => 'ES', 'visitors' => 1],
            ['countryCode' => 'GB', 'visitors' => 1],
            ['countryCode' => null, 'visitors' => 1],
        ], $countries);
    }

    public function test_visitors_by_device__when_mobile_and_desktop_visitors__should_count_landings_per_device(): void
    {
        $this->visit('ana', '2026-12-18 10:00', '/es/', TrafficSource::Instagram, device: DeviceType::Mobile);
        $this->visit('ana', '2026-12-18 10:01', '/es/sobre-mi', TrafficSource::Internal, device: DeviceType::Mobile);
        $this->visit('luis', '2026-12-18 11:00', '/es/', TrafficSource::Direct, device: DeviceType::Mobile);
        $this->visit('eva', '2026-12-18 12:00', '/es/', TrafficSource::Direct, device: DeviceType::Desktop);

        $devices = $this->readModel->visitorsByDevice($this->week());

        $this->assertSame([
            ['device' => 'mobile', 'visitors' => 2],
            ['device' => 'desktop', 'visitors' => 1],
        ], $devices);
    }

    public function test_top_pages__when_page_viewed_twice_by_same_visitor__should_count_two_views_and_one_visitor(): void
    {
        $this->visit('ana', '2026-12-18 10:00', '/es/', TrafficSource::Instagram);
        $this->visit('ana', '2026-12-18 10:05', '/es/', TrafficSource::Internal);
        $this->visit('luis', '2026-12-18 11:00', '/es/sobre-mi', TrafficSource::Direct);

        $pages = $this->readModel->topPages($this->week(), 10);

        $this->assertSame([
            ['path' => '/es/', 'pageViews' => 2, 'visitors' => 1],
            ['path' => '/es/sobre-mi', 'pageViews' => 1, 'visitors' => 1],
        ], $pages);
    }

    private function week(): DateRange
    {
        return DateRange::create(new \DateTimeImmutable('2026-12-12'), new \DateTimeImmutable('2026-12-18'));
    }

    private function visit(
        string $visitor,
        string $at,
        string $path,
        TrafficSource $source,
        ?string $referrerHost = null,
        ?string $country = 'ES',
        DeviceType $device = DeviceType::Mobile,
    ): void
    {
        $occurredOn = new \DateTimeImmutable($at);
        $hash       = $this->hashFor($visitor, $occurredOn->format('Y-m-d'));

        $this->pageViews->save(PageView::create(
            PageViewId::generate(),
            $occurredOn,
            $path,
            TrafficOrigin::create($source, $referrerHost),
            $country,
            $device,
            $hash,
            !$this->pageViews->existsForVisitor($hash),
        ));
    }

    private function interact(string $visitor, string $at, InteractionType $type, ArtworkId $artworkId): void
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

    private function createArtwork(string $title): Artwork
    {
        $artwork = Artwork::create(
            id:            ArtworkId::generate(),
            title:         ArtworkTitle::create($title),
            titleEn:       null,
            description:   null,
            descriptionEn: null,
            technique:     null,
            techniqueEn:   null,
            dimensions:    null,
            year:          null,
            price:         null,
            imageFilename: 'gatos.jpg',
            shopUrl:       null,
            isAvailable:   true,
            sortOrder:     1,
        );
        $this->getService(ArtworkRepository::class)->save($artwork);

        return $artwork;
    }
}
