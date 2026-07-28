<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\Enums;

enum SettlementStatus: string
{
    case DRAFT = 'draft';
    case ACTIVE = 'active';
    case RECONCILING = 'reconciling';
    case ALERT = 'alert';
    case CLOSED = 'closed';
}
