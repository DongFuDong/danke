<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Enums;

enum RoomStateActionType: string
{
    case SYSTEM = 'system';
    case MANUAL = 'manual';
}
