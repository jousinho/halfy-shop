<?php

declare(strict_types=1);

namespace App\Infrastructure\Geo;

use App\Application\Analytics\Shared\GeoIpLocator;
use GeoIp2\Database\Reader;
use Psr\Log\LoggerInterface;

final class MaxMindGeoIpLocator implements GeoIpLocator
{
    private ?Reader $reader = null;
    private bool $readerUnavailable = false;

    public function __construct(
        private readonly string $geoIpDatabasePath,
        private readonly LoggerInterface $logger,
    ) {}

    public function countryFor(string $ip): ?string
    {
        if (!$this->isPublicIp($ip)) {
            return null;
        }

        $reader = $this->reader();
        if ($reader === null) {
            return null;
        }

        try {
            return $reader->country($ip)->country->isoCode;
        } catch (\Throwable) {
            return null;
        }
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    private function reader(): ?Reader
    {
        if ($this->reader !== null || $this->readerUnavailable) {
            return $this->reader;
        }

        try {
            $this->reader = new Reader($this->geoIpDatabasePath);
        } catch (\Throwable $e) {
            $this->readerUnavailable = true;
            $this->logger->warning('GeoIP database unavailable, countries will not be recorded', [
                'path'  => $this->geoIpDatabasePath,
                'error' => $e->getMessage(),
            ]);
        }

        return $this->reader;
    }
}
