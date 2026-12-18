<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Service;

use App\Domain\Analytics\ValueObject\TrafficOrigin;
use App\Domain\Analytics\ValueObject\TrafficSource;

final class TrafficSourceResolver
{
    private const INSTAGRAM_IN_APP_BROWSER = '/\bInstagram\b/i';
    private const INSTAGRAM_HOST           = '/(^|\.)instagram\.com$/';
    private const SEARCH_ENGINE_HOST       = '/(^|\.)(google\.[a-z.]+|bing\.com|duckduckgo\.com|yahoo\.[a-z.]+|ecosia\.org|yandex\.[a-z.]+|search\.brave\.com|qwant\.com)$/';

    /**
     * Instagram's in-app browser identifies itself in the User-Agent even when it sends no referer,
     * so it is checked before the referer. Other sites only keep their referrer host.
     */
    public function resolve(?string $userAgent, ?string $referer, string $ownHost): TrafficOrigin
    {
        $referrerHost = $this->extractHost($referer);

        if ($referrerHost !== null && $this->isOwnHost($referrerHost, $ownHost)) {
            return TrafficOrigin::create(TrafficSource::Internal, null);
        }

        $source = match (true) {
            $this->isInstagram($userAgent ?? '', $referrerHost) => TrafficSource::Instagram,
            $this->isSearchEngine($referrerHost)                => TrafficSource::Search,
            $referrerHost !== null                              => TrafficSource::Referral,
            default                                             => TrafficSource::Direct,
        };

        return TrafficOrigin::create($source, $referrerHost);
    }

    private function extractHost(?string $referer): ?string
    {
        if ($referer === null || trim($referer) === '') {
            return null;
        }

        $host = parse_url(trim($referer), PHP_URL_HOST);

        return is_string($host) && $host !== '' ? mb_strtolower($host) : null;
    }

    private function isOwnHost(string $referrerHost, string $ownHost): bool
    {
        return $this->withoutWww($referrerHost) === $this->withoutWww(mb_strtolower($ownHost));
    }

    private function withoutWww(string $host): string
    {
        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    private function isInstagram(string $userAgent, ?string $referrerHost): bool
    {
        return preg_match(self::INSTAGRAM_IN_APP_BROWSER, $userAgent) === 1
            || ($referrerHost !== null && preg_match(self::INSTAGRAM_HOST, $referrerHost) === 1);
    }

    private function isSearchEngine(?string $referrerHost): bool
    {
        return $referrerHost !== null && preg_match(self::SEARCH_ENGINE_HOST, $referrerHost) === 1;
    }
}
