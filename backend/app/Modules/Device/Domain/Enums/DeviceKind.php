<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum DeviceKind: string
{
    case GATEWAY = 'gateway';
    case ROOM_DEVICE = 'room_device';
    case PUBLIC_DEVICE = 'public_device';
    case MONITOR = 'monitor';
    case STORAGE_DEVICE = 'storage_device';
    case STORAGE_SLOT = 'storage_slot';
    case UNKNOWN = 'unknown';
}
