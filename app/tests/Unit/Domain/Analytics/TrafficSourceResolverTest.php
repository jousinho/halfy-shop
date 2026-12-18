<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Analytics;

use App\Domain\Analytics\Service\TrafficSourceResolver;
use App\Domain\Analytics\ValueObject\TrafficSource;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TrafficSourceResolverTest extends TestCase
{
    private const OWN_HOST       = 'www.annapownall.com';
    private const DESKTOP_CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
    private const INSTAGRAM_IOS  = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Instagram 357.0.0.25.101 (iPhone15,2; iOS 18_1; es_ES; es; scale=3.00; 1179x2556; 662584315)';
    private const FACEBOOK_IOS   = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 [FBAN/FBIOS;FBAV/490.0.0.40.107;FBBV/662584315;FBDV/iPhone15,2]';

    private TrafficSourceResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new TrafficSourceResolver();
    }

    public function test_resolve_source__when_user_agent_is_instagram_in_app_without_referer__should_be_instagram(): void
    {
        $origin = $this->resolver->resolve(self::INSTAGRAM_IOS, null, self::OWN_HOST);

        $this->assertSame(TrafficSource::Instagram, $origin->source());
        $this->assertNull($origin->referrerHost());
    }

    public function test_resolve_source__when_referer_is_instagram_link_shim__should_be_instagram_and_keep_host(): void
    {
        $origin = $this->resolver->resolve(self::DESKTOP_CHROME, 'https://l.instagram.com/', self::OWN_HOST);

        $this->assertSame(TrafficSource::Instagram, $origin->source());
        $this->assertSame('l.instagram.com', $origin->referrerHost());
    }

    /** @return iterable<string, array{string}> */
    public static function searchEngines(): iterable
    {
        yield 'google es'  => ['https://www.google.es/'];
        yield 'google com' => ['https://www.google.com/'];
        yield 'bing'       => ['https://www.bing.com/search?q=anna'];
        yield 'duckduckgo' => ['https://duckduckgo.com/'];
    }

    #[DataProvider('searchEngines')]
    public function test_resolve_source__when_referer_is_search_engine__should_be_search(string $referer): void
    {
        $origin = $this->resolver->resolve(self::DESKTOP_CHROME, $referer, self::OWN_HOST);

        $this->assertSame(TrafficSource::Search, $origin->source());
    }

    public function test_resolve_source__when_referer_is_other_social_network__should_be_referral_keeping_its_host(): void
    {
        $origin = $this->resolver->resolve(self::DESKTOP_CHROME, 'https://es.pinterest.com/', self::OWN_HOST);

        $this->assertSame(TrafficSource::Referral, $origin->source());
        $this->assertSame('es.pinterest.com', $origin->referrerHost());
    }

    public function test_resolve_source__when_user_agent_is_facebook_in_app_without_referer__should_be_direct(): void
    {
        $origin = $this->resolver->resolve(self::FACEBOOK_IOS, null, self::OWN_HOST);

        $this->assertSame(TrafficSource::Direct, $origin->source());
    }

    public function test_resolve_source__when_referer_is_unknown_site__should_be_referral_with_host(): void
    {
        $origin = $this->resolver->resolve(self::DESKTOP_CHROME, 'https://Blog-De-Arte.example.org/post/1', self::OWN_HOST);

        $this->assertSame(TrafficSource::Referral, $origin->source());
        $this->assertSame('blog-de-arte.example.org', $origin->referrerHost());
    }

    public function test_resolve_source__when_referer_is_own_domain__should_be_internal(): void
    {
        $origin = $this->resolver->resolve(self::DESKTOP_CHROME, 'https://www.annapownall.com/es/', self::OWN_HOST);

        $this->assertSame(TrafficSource::Internal, $origin->source());
        $this->assertNull($origin->referrerHost());
    }

    public function test_resolve_source__when_referer_is_own_domain_without_www__should_be_internal(): void
    {
        $origin = $this->resolver->resolve(self::DESKTOP_CHROME, 'https://annapownall.com/es/', self::OWN_HOST);

        $this->assertSame(TrafficSource::Internal, $origin->source());
    }

    public function test_resolve_source__when_instagram_user_browses_internally__should_be_internal(): void
    {
        $origin = $this->resolver->resolve(self::INSTAGRAM_IOS, 'https://www.annapownall.com/es/', self::OWN_HOST);

        $this->assertSame(TrafficSource::Internal, $origin->source());
    }

    public function test_resolve_source__when_no_referer_and_regular_browser__should_be_direct(): void
    {
        $origin = $this->resolver->resolve(self::DESKTOP_CHROME, null, self::OWN_HOST);

        $this->assertSame(TrafficSource::Direct, $origin->source());
    }

    public function test_resolve_source__when_referer_is_malformed__should_be_direct(): void
    {
        $origin = $this->resolver->resolve(self::DESKTOP_CHROME, 'not a url', self::OWN_HOST);

        $this->assertSame(TrafficSource::Direct, $origin->source());
    }
}
