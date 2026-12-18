<?php

declare(strict_types=1);

namespace App\Domain\Analytics\ValueObject;

enum TrafficSource: string
{
    case Instagram = 'instagram';
    case Search    = 'search';
    case Referral  = 'referral';
    case Internal  = 'internal';
    case Direct    = 'direct';
}
