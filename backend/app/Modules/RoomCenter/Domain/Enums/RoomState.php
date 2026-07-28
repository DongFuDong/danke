<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Enums;

enum RoomState: string
{
    case IDLE = 'IDLE';
    case LOCKED = 'LOCKED';
    case WAIT_USE = 'WAIT_USE';
    case IN_USE = 'IN_USE';
    case WAIT_CLEAN = 'WAIT_CLEAN';
    case CLEANING = 'CLEANING';
    case MAINTENANCE = 'MAINTENANCE';
    case DISABLED = 'DISABLED';
}
