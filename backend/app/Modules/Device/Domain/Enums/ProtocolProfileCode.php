<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum ProtocolProfileCode: string
{
    case MQTT_STANDARD = 'mqtt_standard';
    case K500_RELAY = 'k500_relay';
    case LOW_DEVICE_TIMER = 'low_device_timer';
    case LOW_DEVICE_BOX = 'low_device_box';
    case LOW_DEVICE_CHESS_BOX = 'low_device_chess_box';
    case HIKVISION_EZVIZ = 'hikvision_ezviz';
    case CUPBOARD_MULTI_CHANNEL = 'cupboard_multi_channel';
    case LEGACY_DIRECT = 'legacy_direct';
    case NONE = 'none';
}
