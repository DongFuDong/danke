<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum HealthStatus: string
{
    case HEALTHY = 'healthy';
    case WARNING = 'warning';
    case ERROR = 'error';
    case UNKNOWN = 'unknown';
}
