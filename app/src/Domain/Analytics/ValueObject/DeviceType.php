<?php

declare(strict_types=1);

namespace App\Domain\Analytics\ValueObject;

enum DeviceType: string
{
    case Mobile  = 'mobile';
    case Tablet  = 'tablet';
    case Desktop = 'desktop';
}
