<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Geo;

use App\Infrastructure\Geo\MaxMindGeoIpLocator;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class MaxMindGeoIpLocatorTest extends TestCase
{
    public function test_country_for__when_database_file_is_missing__should_return_null_without_throwing(): void
    {
        $locator = new MaxMindGeoIpLocator('/nonexistent/GeoLite2-Country.mmdb', new NullLogger());

        $this->assertNull($locator->countryFor('81.0.0.1'));
    }

    public function test_country_for__when_database_file_is_missing__should_log_warning_only_once(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('warning');
        $locator = new MaxMindGeoIpLocator('/nonexistent/GeoLite2-Country.mmdb', $logger);

        $locator->countryFor('81.0.0.1');
        $locator->countryFor('81.0.0.2');
    }

    public function test_country_for__when_ip_is_private__should_return_null_without_opening_database(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('warning');
        $locator = new MaxMindGeoIpLocator('/nonexistent/GeoLite2-Country.mmdb', $logger);

        $this->assertNull($locator->countryFor('192.168.1.10'));
        $this->assertNull($locator->countryFor('127.0.0.1'));
        $this->assertNull($locator->countryFor(''));
    }
}
