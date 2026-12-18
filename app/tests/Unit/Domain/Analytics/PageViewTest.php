<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Analytics;

use App\Domain\Analytics\Entity\PageView;
use App\Domain\Analytics\ValueObject\DeviceType;
use App\Domain\Analytics\ValueObject\PageViewId;
use App\Domain\Analytics\ValueObject\TrafficOrigin;
use App\Domain\Analytics\ValueObject\TrafficSource;
use App\Domain\Analytics\ValueObject\VisitorHash;
use PHPUnit\Framework\TestCase;

final class PageViewTest extends TestCase
{
    public function test_create_page_view__when_country_code_is_lowercase__should_store_uppercase(): void
    {
        $pageView = $this->buildPageView(countryCode: 'es');

        $this->assertSame('ES', $pageView->countryCode());
    }

    public function test_create_page_view__when_country_code_is_invalid__should_store_null(): void
    {
        $pageView = $this->buildPageView(countryCode: 'Spain');

        $this->assertNull($pageView->countryCode());
    }

    public function test_create_page_view__when_path_is_too_long__should_truncate_to_500(): void
    {
        $pageView = $this->buildPageView(path: '/' . str_repeat('a', 800));

        $this->assertSame(500, mb_strlen($pageView->path()));
    }

    private function buildPageView(string $path = '/es/', ?string $countryCode = 'ES'): PageView
    {
        return PageView::create(
            PageViewId::generate(),
            new \DateTimeImmutable('2026-12-18 10:00'),
            $path,
            TrafficOrigin::create(TrafficSource::Instagram, 'l.instagram.com'),
            $countryCode,
            DeviceType::Mobile,
            VisitorHash::compute('secret', new \DateTimeImmutable('2026-12-18'), '1.2.3.4', 'UA'),
            true,
        );
    }
}
