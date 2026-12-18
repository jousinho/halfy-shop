<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Analytics;

use App\Domain\Analytics\Service\DeviceDetector;
use App\Domain\Analytics\ValueObject\DeviceType;
use PHPUnit\Framework\TestCase;

final class DeviceDetectorTest extends TestCase
{
    public function test_detect_device__when_user_agent_is_iphone__should_be_mobile(): void
    {
        $userAgent = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';

        $this->assertSame(DeviceType::Mobile, (new DeviceDetector())->detect($userAgent));
    }

    public function test_detect_device__when_user_agent_is_android_phone__should_be_mobile(): void
    {
        $userAgent = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';

        $this->assertSame(DeviceType::Mobile, (new DeviceDetector())->detect($userAgent));
    }

    public function test_detect_device__when_user_agent_is_ipad__should_be_tablet(): void
    {
        $userAgent = 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

        $this->assertSame(DeviceType::Tablet, (new DeviceDetector())->detect($userAgent));
    }

    public function test_detect_device__when_user_agent_is_android_tablet__should_be_tablet(): void
    {
        $userAgent = 'Mozilla/5.0 (Linux; Android 13; SM-X200) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

        $this->assertSame(DeviceType::Tablet, (new DeviceDetector())->detect($userAgent));
    }

    public function test_detect_device__when_user_agent_is_desktop__should_be_desktop(): void
    {
        $userAgent = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15';

        $this->assertSame(DeviceType::Desktop, (new DeviceDetector())->detect($userAgent));
    }
}
