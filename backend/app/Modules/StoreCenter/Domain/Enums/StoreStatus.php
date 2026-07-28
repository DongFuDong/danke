<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Domain\Enums;

enum StoreStatus: string
{
    case DRAFT = 'draft';
    case PREPARING = 'preparing';
    case ACTIVE = 'active';
    case MAINTENANCE = 'maintenance';
    case PAUSED = 'paused';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::PREPARING => 'Preparing',
            self::ACTIVE => 'Active',
            self::MAINTENANCE => 'Maintenance',
            self::PAUSED => 'Paused',
            self::CLOSED => 'Closed',
        };
    }
}
