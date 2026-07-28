<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum DeviceAlertLevel: string
{
    case INFO = 'info';
    case WARNING = 'warning';
    case ERROR = 'error';
    case CRITICAL = 'critical';
}
