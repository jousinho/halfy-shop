<?php

declare(strict_types=1);

namespace App\Infrastructure\Twig;

use Symfony\Component\Intl\Countries;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class AnalyticsTwigExtension extends AbstractExtension
{
    private const SOURCE_LABELS = [
        'instagram' => 'Instagram',
        'search'    => 'Buscadores',
        'referral'  => 'Otras webs',
        'internal'  => 'Navegación interna',
        'direct'    => 'Directo / apps sin identificar',
    ];

    private const DEVICE_LABELS = [
        'mobile'  => 'Móvil',
        'tablet'  => 'Tablet',
        'desktop' => 'Ordenador',
    ];

    public function getFilters(): array
    {
        return [
            new TwigFilter('traffic_source_label', $this->trafficSourceLabel(...)),
            new TwigFilter('device_label', $this->deviceLabel(...)),
            new TwigFilter('country_name', $this->countryName(...)),
        ];
    }

    public function trafficSourceLabel(string $source): string
    {
        return self::SOURCE_LABELS[$source] ?? $source;
    }

    public function deviceLabel(string $device): string
    {
        return self::DEVICE_LABELS[$device] ?? $device;
    }

    public function countryName(?string $countryCode): string
    {
        if ($countryCode === null) {
            return 'Desconocido';
        }

        return Countries::exists($countryCode) ? Countries::getName($countryCode, 'es') : $countryCode;
    }
}
