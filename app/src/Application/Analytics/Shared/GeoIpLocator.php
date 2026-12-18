<?php

declare(strict_types=1);

namespace App\Application\Analytics\Shared;

interface GeoIpLocator
{
    /** ISO 3166-1 alpha-2 country code, or null when unknown. Must never throw. */
    public function countryFor(string $ip): ?string;
}
