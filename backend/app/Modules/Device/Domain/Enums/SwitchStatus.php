<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum SwitchStatus: string
{
    case ON = 'on';
    case OFF = 'off';
    case UNKNOWN = 'unknown';
}
