<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum GatewayType: string
{
    case IOT_BRIDGE = 'iot_bridge';
    case LEGACY_LOCK = 'legacy_lock';
    case CAMERA_PLATFORM = 'camera_platform';
    case STORAGE_CONTROLLER = 'storage_controller';
    case NONE = 'none';
}
