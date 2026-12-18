<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Service;

final class BotDetector
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|facebookexternalhit|facebookcatalog|embedly|preview|'
        . 'curl|wget|python|httpclient|okhttp|go-http|java\/|libwww|scrapy|headless|lighthouse|'
        . 'pingdom|uptime|monitor|validator|feedfetcher|mediapartners|whatsapp\/|'
        . 'discord|slack|skype|vkshare|bitlybot|ahrefs|semrush|mj12|dotbot|petalbot|bytespider|gptbot|claude|perplexity/i';

    public function isBot(?string $userAgent): bool
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return true;
        }

        return preg_match(self::BOT_PATTERN, $userAgent) === 1;
    }
}
