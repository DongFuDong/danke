<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Enums;

enum RoomSizeType: string
{
    case STANDARD = 'standard';
    case SMALL = 'small';
    case MEDIUM = 'medium';
    case LARGE = 'large';
}
