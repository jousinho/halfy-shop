<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Service;

use App\Domain\Analytics\ValueObject\DeviceType;

final class DeviceDetector
{
    public function detect(?string $userAgent): DeviceType
    {
        $userAgent ??= '';

        if (preg_match('/ipad|tablet|kindle|silk|playbook|(android(?!.*mobile))/i', $userAgent) === 1) {
            return DeviceType::Tablet;
        }

        if (preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|iemobile|windows phone/i', $userAgent) === 1) {
            return DeviceType::Mobile;
        }

        return DeviceType::Desktop;
    }
}
