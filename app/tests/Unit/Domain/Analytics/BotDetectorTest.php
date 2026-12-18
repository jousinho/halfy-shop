<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Analytics;

use App\Domain\Analytics\Service\BotDetector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BotDetectorTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function bots(): iterable
    {
        yield 'googlebot'         => ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'];
        yield 'bingbot'           => ['Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)'];
        yield 'facebook preview'  => ['facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)'];
        yield 'whatsapp preview'  => ['WhatsApp/2.23.20.0'];
        yield 'curl'              => ['curl/8.4.0'];
        yield 'headless chrome'   => ['Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/120.0.0.0 Safari/537.36'];
        yield 'ahrefs'            => ['Mozilla/5.0 (compatible; AhrefsBot/7.0; +http://ahrefs.com/robot/)'];
    }

    #[DataProvider('bots')]
    public function test_is_bot__when_user_agent_is_known_bot__should_return_true(string $userAgent): void
    {
        $this->assertTrue((new BotDetector())->isBot($userAgent));
    }

    /** @return iterable<string, array{string}> */
    public static function humans(): iterable
    {
        yield 'desktop chrome'     => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'];
        yield 'iphone safari'      => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1'];
        yield 'instagram in-app'   => ['Mozilla/5.0 (Linux; Android 14; Pixel 8 Build/AP2A.240805.005; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/131.0.6778.39 Mobile Safari/537.36 Instagram 357.0.0.25.101 Android (34/14; 420dpi; 1080x2400; Google/google; Pixel 8; shiba; shiba; es_ES; 662584315)'];
        yield 'pinterest in-app'   => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 [Pinterest/iOS]'];
    }

    #[DataProvider('humans')]
    public function test_is_bot__when_user_agent_is_real_browser__should_return_false(string $userAgent): void
    {
        $this->assertFalse((new BotDetector())->isBot($userAgent));
    }

    public function test_is_bot__when_user_agent_is_empty__should_return_true(): void
    {
        $this->assertTrue((new BotDetector())->isBot(''));
        $this->assertTrue((new BotDetector())->isBot(null));
    }
}
