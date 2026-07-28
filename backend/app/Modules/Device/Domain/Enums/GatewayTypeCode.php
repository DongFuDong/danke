<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum GatewayTypeCode: string
{
    case MQTT = 'mqtt';
    case K500 = 'k500';
    case LEGACY_LOCK = 'legacy_lock';
    case HIKVISION_EZVIZ = 'hikvision_ezviz';
    case CUPBOARD_CONTROLLER = 'cupboard_controller';
    case NONE = 'none';
}
