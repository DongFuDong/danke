<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Enums;

enum OnlineStatus: string
{
    case ONLINE = 'online';
    case OFFLINE = 'offline';
    case UNKNOWN = 'unknown';
}
