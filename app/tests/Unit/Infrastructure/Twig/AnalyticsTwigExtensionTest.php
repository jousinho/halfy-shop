<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Twig;

use App\Infrastructure\Twig\AnalyticsTwigExtension;
use PHPUnit\Framework\TestCase;

final class AnalyticsTwigExtensionTest extends TestCase
{
    public function test_device_label__when_device_is_mobile__should_return_movil(): void
    {
        $this->assertSame('Móvil', (new AnalyticsTwigExtension())->deviceLabel('mobile'));
    }

    public function test_traffic_source_label__when_source_is_unknown__should_return_it_unchanged(): void
    {
        $this->assertSame('mastodon', (new AnalyticsTwigExtension())->trafficSourceLabel('mastodon'));
    }
}
