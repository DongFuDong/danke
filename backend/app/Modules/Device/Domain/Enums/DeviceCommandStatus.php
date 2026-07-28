<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum DeviceCommandStatus: string
{
    case PENDING = 'PENDING';
    case SENT = 'SENT';
    case ACKED = 'ACKED';
    case TIMEOUT = 'TIMEOUT';
    case RETRYING = 'RETRYING';
    case FAILED = 'FAILED';
    case CANCELLED = 'CANCELLED';
}
