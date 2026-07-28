<?php

declare(strict_types=1);

namespace App\Modules\Store\Domain\Enums;

enum StoreStatus: string
{
    case DRAFT = 'draft';
    case ACTIVE = 'active';
    case MAINTENANCE = 'maintenance';
    case PAUSED = 'paused';
    case EXPIRED = 'expired';
    case CLOSED = 'closed';
}
