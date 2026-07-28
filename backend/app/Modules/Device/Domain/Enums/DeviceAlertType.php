<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum DeviceAlertType: string
{
    case COMMAND_TIMEOUT = 'command_timeout';
    case COMMAND_ACK_FAILED = 'command_ack_failed';
    case DEVICE_OFFLINE = 'device_offline';
    case DEVICE_LONG_OFFLINE = 'device_long_offline';
    case RECEIPT_UNMATCHED = 'receipt_unmatched';
}
