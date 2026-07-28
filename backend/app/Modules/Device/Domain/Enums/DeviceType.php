<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum DeviceType: string
{
    case GATEWAY = 'gateway';
    case ACCESS_CONTROL = 'access_control';
    case ENVIRONMENT = 'environment';
    case LIGHTING = 'lighting';
    case POWER = 'power';
    case MONITORING = 'monitoring';
    case STORAGE = 'storage';
    case UNKNOWN = 'unknown';
}
