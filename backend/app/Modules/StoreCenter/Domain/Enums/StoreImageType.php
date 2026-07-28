<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Enums;

enum StoreImageType: string
{
    case STOREFRONT = 'storefront';
    case MAP_GUIDE = 'map_guide';
    case GALLERY = 'gallery';
    case LICENSE = 'license';
    case POSTER = 'poster';
}
