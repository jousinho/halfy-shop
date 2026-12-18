<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Analytics;

use App\Application\Analytics\RecordPageView\RecordPageViewCommand;
use App\Application\Analytics\RecordPageView\RecordPageViewService;
use App\Application\Analytics\Shared\GeoIpLocator;
use App\Domain\Analytics\Entity\PageView;
use App\Domain\Analytics\Repository\PageViewRepository;
use App\Domain\Analytics\Service\BotDetector;
use App\Domain\Analytics\Service\DeviceDetector;
use App\Domain\Analytics\Service\TrafficSourceResolver;
use App\Domain\Analytics\ValueObject\DeviceType;
use App\Domain\Analytics\ValueObject\TrafficSource;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class RecordPageViewServiceTest extends TestCase
{
    private const INSTAGRAM_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Instagram 357.0.0.25.101';

    private PageViewRepository&MockObject $repository;
    private GeoIpLocator&MockObject $geoIpLocator;
    private RecordPageViewService $service;

    protected function setUp(): void
    {
        $this->repository   = $this->createMock(PageViewRepository::class);
        $this->geoIpLocator = $this->createMock(GeoIpLocator::class);
        $this->service      = new RecordPageViewService(
            $this->repository,
            $this->geoIpLocator,
            new BotDetector(),
            new DeviceDetector(),
            new TrafficSourceResolver(),
            'test-secret',
        );
    }

    public function test_record_page_view__when_visitor_comes_from_instagram__should_save_with_source_country_and_device(): void
    {
        $this->geoIpLocator->method('countryFor')->with('81.0.0.1')->willReturn('ES');

        $saved = null;
        $this->repository->expects($this->once())->method('save')
            ->willReturnCallback(function (PageView $pageView) use (&$saved): void { $saved = $pageView; });

        $this->service->execute($this->buildCommand(self::INSTAGRAM_UA));

        $this->assertSame(TrafficSource::Instagram, $saved->source());
        $this->assertSame('ES', $saved->countryCode());
        $this->assertSame(DeviceType::Mobile, $saved->device());
        $this->assertSame('/es/', $saved->path());
    }

    public function test_record_page_view__with_any_visitor__should_not_store_the_ip(): void
    {
        $saved = null;
        $this->repository->method('save')
            ->willReturnCallback(function (PageView $pageView) use (&$saved): void { $saved = $pageView; });

        $this->service->execute($this->buildCommand(self::INSTAGRAM_UA));

        $this->assertStringNotContainsString('81.0.0.1', serialize($saved));
    }

    public function test_record_page_view__when_user_agent_is_bot__should_not_save(): void
    {
        $this->repository->expects($this->never())->method('save');

        $this->service->execute($this->buildCommand('Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'));
    }

    public function test_record_page_view__when_first_page_of_the_day__should_be_landing(): void
    {
        $this->repository->method('existsForVisitor')->willReturn(false);

        $saved = null;
        $this->repository->method('save')
            ->willReturnCallback(function (PageView $pageView) use (&$saved): void { $saved = $pageView; });

        $this->service->execute($this->buildCommand(self::INSTAGRAM_UA));

        $this->assertTrue($saved->isLanding());
    }

    public function test_record_page_view__when_visitor_already_viewed_a_page_today__should_not_be_landing(): void
    {
        $this->repository->method('existsForVisitor')->willReturn(true);

        $saved = null;
        $this->repository->method('save')
            ->willReturnCallback(function (PageView $pageView) use (&$saved): void { $saved = $pageView; });

        $this->service->execute($this->buildCommand(self::INSTAGRAM_UA));

        $this->assertFalse($saved->isLanding());
    }

    private function buildCommand(?string $userAgent): RecordPageViewCommand
    {
        return RecordPageViewCommand::create(
            '/es/',
            '81.0.0.1',
            $userAgent,
            null,
            'www.annapownall.com',
            new \DateTimeImmutable('2026-12-18 19:05'),
        );
    }
}
