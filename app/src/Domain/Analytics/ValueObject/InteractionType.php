<?php

declare(strict_types=1);

namespace App\Domain\Analytics\ValueObject;

enum InteractionType: string
{
    case ArtworkOpened = 'artwork_opened';
    case ShopClicked   = 'shop_clicked';
}
