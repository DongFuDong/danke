<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum StateConfidence: string
{
    case HIGH = 'high';
    case MEDIUM = 'medium';
    case LOW = 'low';
    case LEGACY = 'legacy';
}
