<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum DeviceStatus: string
{
    case ACTIVE = 'active';
    case DISABLED = 'disabled';
    case MAINTENANCE = 'maintenance';
    case ARCHIVED = 'archived';
}
