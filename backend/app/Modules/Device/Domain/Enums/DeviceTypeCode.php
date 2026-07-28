<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum DeviceTypeCode: string
{
    case DOOR_LOCK = 'door_lock';
    case AIR_CONDITIONER = 'air_conditioner';
    case LIGHT_GENERAL = 'light_general';
    case LIGHT_AMBIENT = 'light_ambient';
    case LIGHT_SIGN = 'light_sign';
    case LIGHT_CORRIDOR = 'light_corridor';
    case LIGHT_STRIP = 'light_strip';
    case LIGHT_TUBE = 'light_tube';
    case CURTAIN = 'curtain';
    case SOCKET = 'socket';
    case GATEWAY_K500 = 'gateway_k500';
    case CAMERA_MONITOR = 'camera_monitor';
    case PUBLIC_CONTROL_PANEL = 'public_control_panel';
    case CUPBOARD_CABINET = 'cupboard_cabinet';
    case CUPBOARD_DOOR = 'cupboard_door';
    case UNKNOWN = 'unknown';
}
